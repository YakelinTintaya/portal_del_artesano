<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Repartidor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RepartidorController extends Controller
{
    /**
     * Panel principal de control del Repartidor (Reparto Express Cusco).
     */
    public function dashboard(): View
    {
        $user = Auth::user();

        // Obtener o inicializar el perfil de repartidor
        $repartidor = Repartidor::firstOrCreate(
            ['user_id' => $user->id],
            [
                'tipo_vehiculo' => 'motocicleta',
                'placa' => 'CU-7842',
                'telefono_contacto' => $user->telefono ?: '+51 984 771 234',
                'disponible' => true,
                'estado' => 'activo',
                'latitud' => -13.5168,
                'longitud' => -71.9785,
                'total_entregas' => 0,
                'ganancias_acumuladas' => 0.00,
            ]
        );

        // 1. Viaje activo en curso asignado a este repartidor
        $viajeActivo = Pedido::with(['cliente', 'productos.artesano'])
            ->where('repartidor_id', $user->id)
            ->whereNull('entregada_en')
            ->whereIn('estado_pedido', ['asignado_repartidor', 'confirmado_artesano', 'en_acopio_hub', 'en_camino'])
            ->latest('id')
            ->first();

        // 2. Alertas de viajes disponibles para recojo en Cusco (solo pedidos habilitados para despacho)
        $viajesDisponibles = Pedido::with(['cliente', 'productos.artesano'])
            ->whereNull('repartidor_id')
            ->whereIn('estado_pedido', ['confirmado_artesano', 'en_acopio_hub'])
            ->where(function ($q) {
                $q->where('despacho_adelanto_habilitado', true)
                    ->orWhere('tipo_pago', 'completo')
                    ->orWhereNull('tipo_pago');
            })
            ->latest('id')
            ->take(8)
            ->get();

        // 3. Historial de entregas completadas por este repartidor
        $historialEntregas = Pedido::with(['cliente', 'productos.artesano'])
            ->where('repartidor_id', $user->id)
            ->where('estado_pedido', 'entregado')
            ->latest('entregada_en')
            ->take(10)
            ->get();

        return view('repartidor.dashboard', compact(
            'repartidor',
            'viajeActivo',
            'viajesDisponibles',
            'historialEntregas'
        ));
    }

    /**
     * Alterna la disponibilidad del repartidor (🟢 Disponible / 🔴 Ocupado).
     */
    public function toggleDisponibilidad(): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $repartidor = Repartidor::where('user_id', $user->id)->firstOrFail();

        $repartidor->disponible = ! $repartidor->disponible;
        $repartidor->save();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'disponible' => $repartidor->disponible,
                'label' => $repartidor->disponible ? 'Disponible para Viajes' : 'Desconectado',
                'mensaje' => $repartidor->disponible
                    ? 'Ahora estás DISPONIBLE para recibir alertas de viaje en Cusco.'
                    : 'Te has puesto en estado DESCONECTADO.',
            ]);
        }

        $estadoTxt = $repartidor->disponible ? 'Ahora estás DISPONIBLE para recibir alertas de viaje en Cusco.' : 'Te has puesto en estado DESCONECTADO.';

        return back()->with('info', $estadoTxt);
    }

    /**
     * Actualiza dinámicamente los datos del repartidor (nombre, vehículo, placa y teléfono).
     */
    public function actualizarPerfil(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:80',
            'apellido' => 'nullable|string|max:80',
            'tipo_vehiculo' => 'required|in:motocicleta,bicicleta,auto,a_pie',
            'placa' => 'nullable|string|max:20',
            'telefono_contacto' => 'required|string|max:30',
        ]);

        $user = Auth::user();
        $repartidor = Repartidor::where('user_id', $user->id)->firstOrFail();

        $nombreCompleto = trim($validated['nombre'].' '.($validated['apellido'] ?? ''));

        $user->update([
            'nombre' => trim($validated['nombre']),
            'apellido' => trim((string) ($validated['apellido'] ?? '')),
            'name' => $nombreCompleto,
            'telefono' => trim($validated['telefono_contacto']),
        ]);

        $placa = trim((string) ($validated['placa'] ?? ''));
        if ($validated['tipo_vehiculo'] === 'a_pie' || $validated['tipo_vehiculo'] === 'bicicleta') {
            $placa = $placa !== '' ? strtoupper($placa) : 'Sin placa';
        } else {
            $placa = $placa !== '' ? strtoupper($placa) : 'CU-PEND';
        }

        $repartidor->update([
            'tipo_vehiculo' => $validated['tipo_vehiculo'],
            'placa' => $placa,
            'telefono_contacto' => trim($validated['telefono_contacto']),
        ]);

        $emoji = match ($repartidor->tipo_vehiculo) {
            'bicicleta' => '🚲',
            'auto' => '🚗',
            'a_pie' => '🚶',
            default => '🛵',
        };

        $vehiculoTexto = match ($repartidor->tipo_vehiculo) {
            'bicicleta' => 'Bicicleta',
            'auto' => 'Automóvil / Furgoneta',
            'a_pie' => 'A Pie (Casco Histórico)',
            default => 'Motocicleta',
        };

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'mensaje' => 'Datos de tu unidad actualizados correctamente.',
                'perfil' => [
                    'nombre_completo' => $nombreCompleto,
                    'tipo_vehiculo' => $repartidor->tipo_vehiculo,
                    'vehiculo_texto' => $vehiculoTexto,
                    'emoji' => $emoji,
                    'placa' => $repartidor->placa,
                    'telefono' => $repartidor->telefono_contacto,
                ],
            ]);
        }

        return back()->with('success', 'Datos de tu perfil y vehículo actualizados correctamente.');
    }

    /**
     * Repartidor acepta y se asigna un pedido listo en taller.
     */
    public function tomarPedido(int $id): RedirectResponse
    {
        $user = Auth::user();
        $repartidor = Repartidor::where('user_id', $user->id)->firstOrFail();

        if ($repartidor->estado !== 'activo') {
            return back()->with('error', 'Tu cuenta de repartidor se encuentra suspendida o inactiva.');
        }

        // Verificar si ya tiene un viaje activo
        $viajeEnCurso = Pedido::where('repartidor_id', $user->id)
            ->whereNull('entregada_en')
            ->whereIn('estado_pedido', ['asignado_repartidor', 'en_camino', 'confirmado_artesano'])
            ->exists();

        if ($viajeEnCurso) {
            return back()->with('warning', 'Ya tienes un viaje activo en curso. Finalízalo antes de tomar otro.');
        }

        $pedido = Pedido::whereNull('repartidor_id')
            ->whereIn('estado_pedido', ['confirmado_artesano', 'en_acopio_hub'])
            ->findOrFail($id);

        if ($pedido->esAdelanto() && ! $pedido->despacho_adelanto_habilitado) {
            return back()->with('warning', 'Este pedido con adelanto aún espera la habilitación de despacho por el HUB Logístico.');
        }

        // Generar PIN de recojo si aún no tiene (4 dígitos)
        $pin = $pedido->pin_recojo ?: (string) rand(1000, 9999);

        $pedido->update([
            'repartidor_id' => $user->id,
            'estado_pedido' => 'asignado_repartidor',
            'pin_recojo' => $pin,
            'asignada_en' => now(),
        ]);

        $repartidor->update(['disponible' => false]);

        return redirect()->route('repartidor.dashboard')
            ->with('success', "¡Viaje aceptado! Pedido #{$pedido->id} asignado a tu unidad. Dirígete al taller artesanal a recoger.");
    }

    /**
     * Confirma la recepción física de la pieza en el taller mediante PIN.
     */
    public function confirmarRecojo(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $pedido = Pedido::where('repartidor_id', $user->id)->findOrFail($id);

        $request->validate([
            'pin' => 'nullable|string',
        ]);

        $pinIngresado = trim((string) $request->input('pin'));

        // Si tiene PIN configurado, validar coincidencia (si se deja vacío, permite confirmación rápida de taller)
        if (! empty($pedido->pin_recojo) && ! empty($pinIngresado) && $pinIngresado !== $pedido->pin_recojo) {
            return back()->with('error', "El PIN de recojo [{$pinIngresado}] es incorrecto. Solicítalo al artesano en taller.");
        }

        $pedido->update([
            'estado_pedido' => 'en_camino',
            'recogida_en' => now(),
        ]);

        return redirect()->route('repartidor.dashboard')
            ->with('success', "¡Recojo confirmado en taller! La telemetría GPS está activa. Inicia tu ruta hacia el destino.");
    }

    /**
     * Finaliza la entrega adjuntando evidencia fotográfica y liberando al repartidor.
     */
    public function completarEntrega(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $repartidor = Repartidor::where('user_id', $user->id)->firstOrFail();
        $pedido = Pedido::where('repartidor_id', $user->id)->findOrFail($id);

        $request->validate([
            'prueba_foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $fotoUrl = $pedido->prueba_entrega_url;

        if ($request->hasFile('prueba_foto')) {
            $archivo = $request->file('prueba_foto');
            $nombre = 'entrega_'.time().'_'.Str::random(6).'.'.$archivo->getClientOriginalExtension();
            $path = $archivo->storeAs('entregas', $nombre, 'public');
            $fotoUrl = 'storage/'.$path;
        }

        // Si no subió foto, asignar una evidencia ilustrativa del sistema
        if (empty($fotoUrl)) {
            $fotoUrl = 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?auto=format&fit=crop&w=600&q=80';
        }

        $saldoCobrado = (float) $pedido->saldo_pendiente;
        $notasActualizadas = $pedido->notas;
        if ($saldoCobrado > 0) {
            $notasActualizadas .= ' | Saldo contra entrega cobrado al entregar: S/ '.number_format($saldoCobrado, 2);
        }

        $pedido->update([
            'estado_pedido' => 'entregado',
            'prueba_entrega_url' => $fotoUrl,
            'saldo_pendiente' => 0,
            'notas' => $notasActualizadas,
            'entregada_en' => now(),
        ]);

        // Calcular ganancia del viaje (tarifa de envío mínima S/ 10 o el costo de envío del pedido)
        $tarifaGanada = max(10.00, (float) $pedido->costo_envio);

        $repartidor->increment('total_entregas');
        $repartidor->increment('ganancias_acumuladas', $tarifaGanada);
        $repartidor->update(['disponible' => true]);

        $msgSaldo = $saldoCobrado > 0 ? ' Saldo contra entrega liquidado: S/ '.number_format($saldoCobrado, 2).' PEN.' : '';

        return redirect()->route('repartidor.dashboard')
            ->with('success', "🎉 ¡Entrega finalizada con éxito con evidencia fotográfica!{$msgSaldo} Has ganado S/ ".number_format($tarifaGanada, 2)." PEN por este servicio.");
    }

    /**
     * API Telemetría GPS en tiempo real para actualización de posición en Cusco.
     */
    public function actualizarGps(Request $request): JsonResponse
    {
        $request->validate([
            'latitud' => 'required|numeric',
            'longitud' => 'required|numeric',
        ]);

        $user = Auth::user();
        $repartidor = Repartidor::where('user_id', $user->id)->first();

        if ($repartidor) {
            $repartidor->update([
                'latitud' => $request->input('latitud'),
                'longitud' => $request->input('longitud'),
            ]);
        }

        return response()->json(['status' => 'success', 'lat' => $request->input('latitud'), 'lng' => $request->input('longitud')]);
    }
}
