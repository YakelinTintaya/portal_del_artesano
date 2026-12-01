<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonalizarController extends Controller
{
    /**
     * Muestra el estudio de personalización de regalos y dedicatorias andinas.
     */
    public function index(Request $request): View
    {
        $productoSeleccionadoId = $request->query('producto_id');

        $productosDisponibles = Producto::aprobados()
            ->with('artesano')
            ->where('stock', '>', 0)
            ->get();

        $productoBase = $productoSeleccionadoId
            ? $productosDisponibles->firstWhere('id', (int) $productoSeleccionadoId)
            : $productosDisponibles->first();

        $estilosTarjeta = [
            [
                'id' => 'Carino Andino',
                'nombre' => 'Cariño Andino & Sol de los Incas',
                'icono' => '☀️',
                'subtitulo' => 'Homenaje al Inti Raymi, energía sagrada y bendiciones de los Apus',
                'color' => '#fef3c7',
                'borde' => '#f59e0b',
                'texto_color' => '#78350f',
            ],
            [
                'id' => 'Romance San Blas',
                'nombre' => 'Amor & Romance en San Blas',
                'icono' => '💖',
                'subtitulo' => 'Inspirado en los balcones coloniales y callejones románticos cusqueños',
                'color' => '#ffe4e6',
                'borde' => '#f43f5e',
                'texto_color' => '#881337',
            ],
            [
                'id' => 'Prosperidad Pucara',
                'nombre' => 'Celebración & Prosperidad (Torito de Pucará)',
                'icono' => '🏺',
                'subtitulo' => 'Símbolo ancestral andino de abundancia, salud y protección del hogar',
                'color' => '#ecfdf5',
                'borde' => '#10b981',
                'texto_color' => '#064e3b',
            ],
            [
                'id' => 'Valle Sagrado',
                'nombre' => 'Saludos del Valle Sagrado & Chinchero',
                'icono' => '🦙',
                'subtitulo' => 'Calidez de las tejedoras tradicionales y colores de la tierra andina',
                'color' => '#f5f3ff',
                'borde' => '#8b5cf6',
                'texto_color' => '#4c1d95',
            ],
        ];

        return view('personalizar', compact('productosDisponibles', 'productoBase', 'estilosTarjeta'));
    }

    /**
     * Agrega el regalo personalizado con dedicatoria al carrito de compras.
     */
    public function agregarAlCarrito(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'estilo_tarjeta' => 'required|string|max:100',
            'destinatario' => 'required|string|max:120',
            'remitente' => 'required|string|max:120',
            'mensaje_dedicatoria' => 'required|string|max:500',
            'envoltura_regalo' => 'nullable|boolean',
        ], [
            'destinatario.required' => 'Indica el nombre de la persona que recibirá este detalle.',
            'remitente.required' => 'Indica tu nombre o quién envía el regalo.',
            'mensaje_dedicatoria.required' => 'Escribe las palabras o mensaje de dedicatoria.',
        ]);

        $producto = Producto::where('id', $validated['producto_id'])->where('stock', '>', 0)->firstOrFail();

        // 1. Guardar producto en carrito de sesión
        $carrito = session()->get('carrito', []);
        $prodId = $producto->id;

        if (isset($carrito[$prodId])) {
            $carrito[$prodId]['cantidad'] += 1;
        } else {
            $carrito[$prodId] = [
                'id' => $producto->id,
                'nombre' => $producto->nombre_prod,
                'precio' => $producto->precio_efectivo,
                'cantidad' => 1,
                'imagen' => $producto->imagen_url,
                'artesano' => $producto->artesano?->nombre_completo ?? 'Taller Artesanal',
                'personalizado' => true,
                'tarjeta_estilo' => $validated['estilo_tarjeta'],
                'destinatario' => $validated['destinatario'],
                'remitente' => $validated['remitente'],
                'dedicatoria' => $validated['mensaje_dedicatoria'],
            ];
        }

        session()->put('carrito', $carrito);

        // 2. Si seleccionó empaque especial, activar bandera
        if ($request->boolean('envoltura_regalo')) {
            session()->put('envoltura_regalo', true);
            session()->put('mensaje_regalo_personalizado', $validated['mensaje_dedicatoria']);
        }

        return redirect()->route('carrito.index')->with('success', "¡«{$producto->nombre_prod}» fue personalizado con su dedicatoria andina y agregado a tu bolsa de compra!");
    }
}
