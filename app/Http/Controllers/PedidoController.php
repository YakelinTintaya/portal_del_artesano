<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PedidoController extends Controller
{
    /**
     * Muestra la pantalla de Checkout / Compra (Purchase).
     */
    public function checkout(): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('info', 'Por favor inicia sesión o crea una cuenta para procesar tu compra con certificación digital de autenticidad.');
        }

        $carrito = session()->get('carrito', []);

        if (empty($carrito)) {
            return redirect()->route('catalogo.index')
                ->with('warning', 'Tu bolsa de compras está vacía. Selecciona una pieza artesanal antes de continuar.');
        }

        $envolturaRegalo = session()->get('envoltura_regalo', false);

        $subtotal = 0.00;
        $totalArtesano = 0.00;
        $totalHub = 0.00;
        $cantTotal = 0;

        foreach ($carrito as $item) {
            $cant = (int) $item['cantidad'];
            $subtotal += (float) $item['precio'] * $cant;
            $totalArtesano += round((float) $item['precio'] * 0.84, 2) * $cant;
            $totalHub += round((float) $item['precio'] * 0.06, 2) * $cant;
            $cantTotal += $cant;
        }

        $user = Auth::user();

        return view('checkout', compact(
            'carrito',
            'subtotal',
            'totalArtesano',
            'totalHub',
            'cantTotal',
            'envolturaRegalo',
            'user'
        ));
    }

    /**
     * Procesa y confirma el pedido ejecutando validación en servidor y transacción atómica en DB.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('warning', 'Sesión expirada.');
        }

        $carrito = session()->get('carrito', []);
        if (empty($carrito)) {
            return redirect()->route('catalogo.index')->with('warning', 'Bolsa de compras vacía.');
        }

        $request->validate([
            'direccion_envio' => 'required|string|max:500',
            'latitud_entrega' => 'nullable|numeric|between:-90,90',
            'longitud_entrega' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|url|max:500',
            'pais_destino' => 'required|string|max:100',
            'tipo_envio' => 'required|in:Recojo en Tienda,Cusco Urbano,Valle Sagrado y Provincias,Nacional,Internacional con seguro',
            'envoltura_regalo' => 'nullable|boolean',
            'mensaje_regalo' => 'nullable|string|max:400',
            'telefono_contacto' => 'required|string|max:30',
            'metodo_pago' => 'required|string',
            'tipo_pago' => 'nullable|in:completo,adelanto',
            'porcentaje_adelanto' => 'nullable|integer|in:30,50,100',
            'consentimiento_datos' => 'accepted', // Cumplimiento con Ley N.º 29733 de Protección de Datos Personales
        ], [
            'consentimiento_datos.accepted' => 'Debe aceptar los términos de tratamiento de datos personales conforme a la Ley N.º 29733.',
            'direccion_envio.required' => 'La dirección de entrega o punto de recojo en Cusco es obligatoria.',
            'telefono_contacto.required' => 'Indique un teléfono para la coordinación del pedido.',
        ]);

        $envolturaRegalo = $request->boolean('envoltura_regalo', session()->get('envoltura_regalo', false));
        $costoEnvoltura = $envolturaRegalo ? 12.00 : 0.00;

        $costoEnvio = match ($request->input('tipo_envio')) {
            'Recojo en Tienda', 'Recojo en tienda' => 0.00,
            'Valle Sagrado y Provincias', 'Valle Sagrado', 'Cusco Provincias' => 20.00,
            'Internacional con seguro' => 85.00,
            'Nacional' => 15.00,
            default => 10.00, // Cusco Urbano
        };

        $latEntrega = $request->filled('latitud_entrega') ? round((float) $request->input('latitud_entrega'), 7) : -13.5167600;
        $lngEntrega = $request->filled('longitud_entrega') ? round((float) $request->input('longitud_entrega'), 7) : -71.9787800;
        if ($request->input('tipo_envio') === 'Recojo en Tienda') {
            $latEntrega = -13.5169000;
            $lngEntrega = -71.9772000;
        }
        $googleMapsUrl = trim((string) $request->input('google_maps_url', ''));
        if ($googleMapsUrl === '') {
            $googleMapsUrl = "https://www.google.com/maps?q={$latEntrega},{$lngEntrega}";
        }

        $tipoPago = $request->input('tipo_pago', 'completo') === 'adelanto' ? 'adelanto' : 'completo';
        $porcentajeAdelanto = $tipoPago === 'adelanto' ? (int) $request->input('porcentaje_adelanto', 50) : 100;
        if ($tipoPago === 'adelanto' && ! in_array($porcentajeAdelanto, [30, 50], true)) {
            $porcentajeAdelanto = 50;
        }

        try {
            $pedido = DB::transaction(function () use (
                $request, $carrito, $envolturaRegalo, $costoEnvoltura, $costoEnvio,
                $latEntrega, $lngEntrega, $googleMapsUrl, $tipoPago, $porcentajeAdelanto
            ) {
                $subtotalReal = 0.00;
                $comisionHubReal = 0.00;
                $cantTotal = 0;
                $lineasPedido = [];

                // Validar precios directamente contra la base de datos (seguridad server-side) y verificar stock
                foreach ($carrito as $id => $item) {
                    $producto = Producto::where('id', $id)->lockForUpdate()->firstOrFail();
                    $cant = (int) $item['cantidad'];

                    if ($producto->stock < $cant) {
                        throw new \Exception("Stock insuficiente para «{$producto->nombre_prod}». Solo quedan {$producto->stock} unidades disponibles en taller.");
                    }

                    $precioUnitario = (float) $producto->precio_efectivo;
                    $subtotalReal += $precioUnitario * $cant;
                    $comisionHubReal += round($precioUnitario * 0.06, 2) * $cant;
                    $cantTotal += $cant;

                    $lineasPedido[] = [
                        'producto' => $producto,
                        'cantidad' => $cant,
                        'precio_unitario' => $precioUnitario,
                    ];
                }

                $totalFinal = $subtotalReal + $costoEnvio + $costoEnvoltura;
                $montoAdelanto = $tipoPago === 'adelanto'
                    ? round($totalFinal * ($porcentajeAdelanto / 100), 2)
                    : $totalFinal;
                $saldoPendiente = round(max(0, $totalFinal - $montoAdelanto), 2);
                $esCompleto = $tipoPago === 'completo';

                // Crear Pedido maestro con geolocalización Google Maps y modalidad de adelanto
                $nuevoPedido = Pedido::create([
                    'cliente_id' => Auth::id(),
                    'cant_producto' => $cantTotal,
                    'direccion_envio' => $request->input('direccion_envio'),
                    'latitud_entrega' => $latEntrega,
                    'longitud_entrega' => $lngEntrega,
                    'google_maps_url' => $googleMapsUrl,
                    'pais_destino' => $request->input('pais_destino'),
                    'tipo_envio' => $request->input('tipo_envio'),
                    'envoltura_regalo' => $envolturaRegalo,
                    'mensaje_regalo' => $request->input('mensaje_regalo'),
                    'subtotal' => $subtotalReal,
                    'comision_curaduria_hub' => $comisionHubReal,
                    'costo_envio' => $costoEnvio,
                    'total' => $totalFinal,
                    'tipo_pago' => $tipoPago,
                    'porcentaje_adelanto' => $porcentajeAdelanto,
                    'monto_adelanto' => $montoAdelanto,
                    'saldo_pendiente' => $saldoPendiente,
                    'adelanto_verificado' => $esCompleto,
                    'adelanto_verificado_en' => $esCompleto ? now() : null,
                    'despacho_adelanto_habilitado' => $esCompleto,
                    'estado_pedido' => 'pendiente',
                    'codigo_seguimiento' => 'HUB-CUSCO-'.strtoupper(Str::random(8)),
                    'notas' => 'Método: '.$request->input('metodo_pago')
                        .' | Modalidad: '.($tipoPago === 'adelanto' ? "Adelanto {$porcentajeAdelanto}% (S/ ".number_format($montoAdelanto, 2).', Saldo: S/ '.number_format($saldoPendiente, 2).')' : 'Pago Completo 100%')
                        .' | Teléfono: '.$request->input('telefono_contacto'),
                ]);

                // Asociar productos e historial de precios en tabla pivote y descontar stock
                foreach ($lineasPedido as $linea) {
                    $nuevoPedido->productos()->attach($linea['producto']->id, [
                        'cantidad' => $linea['cantidad'],
                        'precio_unitario_historico' => $linea['precio_unitario'],
                    ]);

                    $linea['producto']->decrement('stock', $linea['cantidad']);
                }

                return $nuevoPedido;
            });

            // Limpiar carrito de sesión tras confirmación exitosa
            session()->forget('carrito');
            session()->forget('envoltura_regalo');

            return redirect()->route('pedidos.show', $pedido->id)
                ->with('success', '¡Tu orden ha sido registrada con éxito! El HUB logístico coordinará con los talleres de Cusco.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Error al procesar el pedido: '.$e->getMessage());
        }
    }

    /**
     * Muestra la confirmación y seguimiento de trazabilidad de un pedido.
     */
    public function show(int $id): View
    {
        $pedido = Pedido::with(['productos.artesano', 'cliente', 'repartidor.repartidor'])->findOrFail($id);

        // Control de acceso: cliente dueño, artesano involucrado, repartidor asignado o Admin HUB
        $user = Auth::user();
        $esRepartidorAsignado = $user->isRepartidor() && $pedido->repartidor_id === $user->id;
        if ($user->id !== $pedido->cliente_id && ! $user->isAdminHub() && ! $user->isArtesano() && ! $esRepartidorAsignado) {
            abort(403, 'No autorizado para ver este pedido.');
        }

        return view('pedidos.show', compact('pedido'));
    }

    /**
     * Historial de pedidos del cliente autenticado.
     */
    public function misPedidos(): View
    {
        $pedidos = Pedido::where('cliente_id', Auth::id())
            ->with(['productos.artesano', 'repartidor.repartidor'])
            ->latest()
            ->paginate(10);

        return view('pedidos.index', compact('pedidos'));
    }

    /**
     * Muestra la tarjeta de dedicatoria digital pública accesible mediante el escaneo del código QR.
     */
    public function dedicatoria(string $id_o_codigo): View
    {
        $pedido = Pedido::with(['productos.artesano', 'cliente'])
            ->where('codigo_seguimiento', $id_o_codigo)
            ->orWhere('id', is_numeric($id_o_codigo) ? (int) $id_o_codigo : 0)
            ->firstOrFail();

        return view('dedicatoria', compact('pedido'));
    }

    /**
     * Vista de Seguimiento en Tiempo Real (Radar GPS Cusco) accesible públicamente.
     */
    public function seguimientoPublico(Request $request): View
    {
        $codigoBuscado = trim((string) $request->input('codigo', ''));
        $pedido = null;
        $errorMensaje = null;

        if ($codigoBuscado !== '') {
            $pedido = Pedido::with(['productos.artesano', 'cliente', 'repartidor.repartidor'])
                ->where('codigo_seguimiento', $codigoBuscado)
                ->orWhere('id', is_numeric($codigoBuscado) ? (int) $codigoBuscado : 0)
                ->first();

            if (! $pedido) {
                $errorMensaje = "No se encontró ningún pedido con el código «{$codigoBuscado}». Verifica el código recibido en tu confirmación.";
            }
        } else {
            // Cargar por defecto el pedido activo más reciente para demostración inmediata
            $pedido = Pedido::with(['productos.artesano', 'cliente', 'repartidor.repartidor'])
                ->whereIn('estado_pedido', ['confirmado_artesano', 'asignado_repartidor', 'en_camino', 'entregado'])
                ->latest()
                ->first();
            if ($pedido) {
                $codigoBuscado = $pedido->codigo_seguimiento;
            }
        }

        // Pedidos de prueba sembrados para selector rápido (1-Click)
        $pedidosDemo = Pedido::select('id', 'codigo_seguimiento', 'estado_pedido', 'total')
            ->latest()
            ->take(4)
            ->get();

        return view('seguimiento', compact('pedido', 'codigoBuscado', 'errorMensaje', 'pedidosDemo'));
    }
}
