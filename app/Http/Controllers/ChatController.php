<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Bandeja de conversaciones en vivo (exclusiva para Cliente y Repartidor).
     * El Administrador HUB es redirigido directamente al Resumen Ejecutivo.
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->isAdminHub()) {
            return redirect()->route('admin.chats.resumen');
        }

        if ($user->isArtesano()) {
            return redirect()->route('artesano.dashboard')
                ->with('warning', 'El chat en vivo está habilitado únicamente entre Cliente y Repartidor.');
        }

        if ($user->isRepartidor()) {
            $conversaciones = Conversacion::where('tipo', 'cliente_repartidor')
                ->where('repartidor_id', $user->id)
                ->with(['cliente', 'pedido', 'ultimoMensaje'])
                ->latest('updated_at')
                ->get();
        } else {
            $conversaciones = Conversacion::where('tipo', 'cliente_repartidor')
                ->where('cliente_id', $user->id)
                ->with(['repartidor', 'pedido', 'ultimoMensaje'])
                ->latest('updated_at')
                ->get();
        }

        return view('chat.index', compact('conversaciones'));
    }

    /**
     * Inicia una conversación en vivo exclusivamente entre Cliente y Repartidor.
     */
    public function iniciar(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        if ($user->isAdminHub()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'El Administrador HUB solo tiene acceso al Resumen Ejecutivo de chats.'], 403);
            }

            return redirect()->route('admin.chats.resumen')
                ->with('warning', 'Como Administrador HUB, solo puedes visualizar el Resumen Ejecutivo de los chats.');
        }

        if ($user->isArtesano()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'El chat en vivo está habilitado únicamente entre Cliente y Repartidor.'], 403);
            }

            return redirect()->route('artesano.dashboard')
                ->with('warning', 'El chat en vivo está habilitado únicamente entre Cliente y Repartidor.');
        }

        $request->validate([
            'repartidor_id' => 'required|exists:users,id',
            'cliente_id' => 'nullable|exists:users,id',
            'pedido_id' => 'nullable|exists:pedidos,id',
            'asunto' => 'nullable|string|max:200',
            'mensaje' => 'nullable|string|max:1500',
            'categoria_consulta' => 'nullable|string|max:100',
        ]);

        $pedidoId = $request->input('pedido_id');
        $repartidorId = $user->isRepartidor() ? $user->id : (int) $request->input('repartidor_id');
        $clienteId = $user->isRepartidor()
            ? (int) ($request->input('cliente_id') ?: ($pedidoId ? Pedido::find($pedidoId)?->cliente_id : 0))
            : $user->id;

        if (! $clienteId) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No se pudo identificar al cliente para iniciar el chat.'], 422);
            }

            return back()->with('error', 'No se pudo identificar al cliente para iniciar el chat.');
        }

        $conversacion = Conversacion::where('tipo', 'cliente_repartidor')
            ->where('cliente_id', $clienteId)
            ->where('repartidor_id', $repartidorId)
            ->when($pedidoId, fn ($q) => $q->where('pedido_id', $pedidoId))
            ->first();

        if (! $conversacion) {
            $asunto = $request->input('asunto');
            if (empty($asunto)) {
                if ($pedidoId) {
                    $pedido = Pedido::find($pedidoId);
                    $asunto = "Coordinación de entrega Pedido #{$pedido?->id} ({$pedido?->codigo_seguimiento})";
                } else {
                    $asunto = 'Coordinación de entrega Express Cusco';
                }
            }

            $conversacion = Conversacion::create([
                'cliente_id' => $clienteId,
                'artesano_id' => null,
                'repartidor_id' => $repartidorId,
                'tipo' => 'cliente_repartidor',
                'producto_id' => null,
                'pedido_id' => $pedidoId,
                'asunto' => $asunto,
                'categoria_consulta' => $request->input('categoria_consulta', 'Coordinación de Entrega Express'),
                'estado' => 'abierto',
                'ultimo_mensaje_at' => now(),
            ]);
        }

        // Si se envió un primer mensaje al iniciar
        if ($request->filled('mensaje')) {
            Mensaje::create([
                'conversacion_id' => $conversacion->id,
                'remitente_id' => $user->id,
                'mensaje' => $request->input('mensaje'),
            ]);

            $conversacion->actualizarResumenHub();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'conversacion_id' => $conversacion->id,
                'redirect_url' => route('chat.show', $conversacion->id),
            ]);
        }

        return redirect()->route('chat.show', $conversacion->id);
    }

    /**
     * Muestra la sala de chat en vivo (exclusiva para Cliente y Repartidor participantes).
     * El Admin HUB es redirigido al Resumen Ejecutivo.
     */
    public function show(int $id): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->isAdminHub()) {
            return redirect()->route('admin.chats.resumen')
                ->with('warning', 'El Administrador HUB solo visualiza el Resumen Ejecutivo de los chats Cliente ↔ Repartidor.');
        }

        if ($user->isArtesano()) {
            abort(403, 'El chat en vivo está habilitado únicamente entre Cliente y Repartidor.');
        }

        $conversacion = Conversacion::with([
            'cliente',
            'repartidor',
            'pedido',
            'mensajes.remitente',
        ])->findOrFail($id);

        // Control estricto: solo chats Cliente <-> Repartidor y solo los dos participantes
        $esCliente = $user->isCliente() && $user->id === $conversacion->cliente_id;
        $esRepartidor = $user->isRepartidor() && $conversacion->repartidor_id !== null && $user->id === $conversacion->repartidor_id;
        $esArtesano = false;
        $esAdmin = false;

        if (! $conversacion->isConRepartidor() || (! $esCliente && ! $esRepartidor)) {
            abort(403, 'No tienes permiso para acceder a esta conversación.');
        }

        // Marcar mensajes del interlocutor como leídos
        Mensaje::where('conversacion_id', $conversacion->id)
            ->where('remitente_id', '!=', $user->id)
            ->where('leido', false)
            ->update([
                'leido' => true,
                'leido_at' => now(),
            ]);

        return view('chat.show', compact('conversacion', 'esCliente', 'esArtesano', 'esRepartidor', 'esAdmin'));
    }

    /**
     * Envío de mensaje en vivo por AJAX o formulario (solo Cliente y Repartidor).
     */
    public function enviarMensaje(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $request->validate([
            'mensaje' => 'required|string|max:2000',
        ]);

        $user = Auth::user();
        $conversacion = Conversacion::with(['repartidor'])->findOrFail($id);

        $esCliente = $user->isCliente() && $user->id === $conversacion->cliente_id;
        $esRepartidor = $user->isRepartidor() && $conversacion->repartidor_id !== null && $user->id === $conversacion->repartidor_id;

        if (! $conversacion->isConRepartidor() || (! $esCliente && ! $esRepartidor)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Solo el Cliente y el Repartidor asignado pueden participar en este chat.'], 403);
            }
            abort(403, 'Solo el Cliente y el Repartidor asignado pueden enviar mensajes en esta conversación.');
        }

        $mensaje = Mensaje::create([
            'conversacion_id' => $conversacion->id,
            'remitente_id' => $user->id,
            'mensaje' => $request->input('mensaje'),
        ]);

        // Actualizar resumen ejecutivo del HUB automáticamente (con salvaguarda)
        try {
            $conversacion->actualizarResumenHub();
        } catch (\Throwable $e) {
            Log::warning('Error actualizando resumen del HUB: '.$e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'mensaje' => [
                    'id' => $mensaje->id,
                    'remitente_id' => $mensaje->remitente_id,
                    'remitente_nombre' => $user->nombre_completo,
                    'es_mio' => true,
                    'mensaje' => e($mensaje->mensaje),
                    'hora' => $mensaje->created_at->format('H:i'),
                    'fecha' => $mensaje->created_at->format('d/m/Y'),
                ],
            ]);
        }

        return back()->with('success', 'Mensaje enviado.');
    }

    /**
     * API JSON: Obtiene mensajes nuevos para el live polling de la sala de chat (solo Cliente y Repartidor).
     */
    public function obtenerNuevosMensajes(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $conversacion = Conversacion::with(['repartidor'])->findOrFail($id);

        $esCliente = $user->isCliente() && $user->id === $conversacion->cliente_id;
        $esRepartidor = $user->isRepartidor() && $conversacion->repartidor_id !== null && $user->id === $conversacion->repartidor_id;

        if (! $conversacion->isConRepartidor() || (! $esCliente && ! $esRepartidor)) {
            return response()->json(['error' => 'No autorizado'], 403);
        }

        $ultimoId = (int) $request->query('ultimo_id', 0);

        $mensajesNuevos = Mensaje::where('conversacion_id', $conversacion->id)
            ->where('id', '>', $ultimoId)
            ->with('remitente')
            ->oldest()
            ->get();

        // Marcar como leídos los mensajes que no sean del usuario actual
        if ($mensajesNuevos->isNotEmpty()) {
            Mensaje::where('conversacion_id', $conversacion->id)
                ->where('id', '>', $ultimoId)
                ->where('remitente_id', '!=', $user->id)
                ->update(['leido' => true, 'leido_at' => now()]);
        }

        $formateados = $mensajesNuevos->map(function ($m) use ($user) {
            return [
                'id' => $m->id,
                'remitente_id' => $m->remitente_id,
                'remitente_nombre' => $m->remitente->nombre_completo ?? 'Usuario',
                'es_mio' => $m->remitente_id === $user->id,
                'mensaje' => e($m->mensaje),
                'hora' => $m->created_at->format('H:i'),
                'fecha' => $m->created_at->format('d/m/Y'),
            ];
        });

        return response()->json([
            'nuevos' => $formateados,
            'max_id' => $mensajesNuevos->max('id') ?? $ultimoId,
        ]);
    }

    /**
     * Vista exclusiva para el Administrador del HUB: Resumen Ejecutivo de los chats Cliente <-> Repartidor.
     */
    public function adminResumenIndex(): View
    {
        if (! Auth::user()->isAdminHub()) {
            abort(403, 'Solo el Administrador HUB puede acceder al Resumen Ejecutivo de chats.');
        }

        $conversaciones = Conversacion::where('tipo', 'cliente_repartidor')
            ->with([
                'cliente',
                'repartidor',
                'pedido',
                'mensajes.remitente',
                'ultimoMensaje',
            ])
            ->latest('updated_at')
            ->paginate(15);

        // Actualizar resúmenes si están vacíos
        foreach ($conversaciones as $c) {
            if (empty($c->resumen_admin) && $c->mensajes->isNotEmpty()) {
                $c->actualizarResumenHub();
            }
        }

        $totalChats = Conversacion::where('tipo', 'cliente_repartidor')->count();
        $chatsAlerta = Conversacion::where('tipo', 'cliente_repartidor')->where('necesita_intervencion_hub', true)->count();
        $chatsResueltos = Conversacion::where('tipo', 'cliente_repartidor')->where('estado', 'resuelto')->count();

        return view('admin.chats-resumen', compact('conversaciones', 'totalChats', 'chatsAlerta', 'chatsResueltos'));
    }

    /**
     * Actualiza el estado o notas del resumen por parte del Administrador HUB.
     */
    public function adminActualizarEstado(Request $request, int $id): RedirectResponse
    {
        if (! Auth::user()->isAdminHub()) {
            abort(403, 'Solo el Administrador HUB puede gestionar el resumen de chats.');
        }

        $request->validate([
            'estado' => 'required|in:abierto,en_espera,resuelto',
            'necesita_intervencion_hub' => 'nullable|boolean',
            'resumen_admin' => 'nullable|string|max:1000',
        ]);

        $conversacion = Conversacion::where('tipo', 'cliente_repartidor')->findOrFail($id);
        $conversacion->update([
            'estado' => $request->input('estado'),
            'necesita_intervencion_hub' => $request->boolean('necesita_intervencion_hub'),
            'resumen_admin' => $request->input('resumen_admin', $conversacion->resumen_admin),
        ]);

        return back()->with('success', "Estado del chat #{$conversacion->id} actualizado correctamente por el HUB.");
    }
}
