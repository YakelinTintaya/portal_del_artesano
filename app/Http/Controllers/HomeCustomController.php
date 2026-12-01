<?php

namespace App\Http\Controllers;

use App\Models\HomeSetting;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeCustomController extends Controller
{
    /**
     * Panel exclusivo del Administrador HUB para personalizar el Inicio (CMS).
     */
    public function index(): View
    {
        $config = HomeSetting::getConfig();

        $productos = Producto::with('artesano:id,nombre,apellido,direccion_arte')
            ->orderByDesc('en_oferta')
            ->orderByDesc('aprobado_hub')
            ->orderByDesc('id')
            ->get();

        $filtrosDisponibles = [
            'Ofertas' => 'Ofertas & Promociones',
            'Textiles' => 'Textiles',
            'Platería' => 'Platería',
            'Cerámica' => 'Cerámica',
            'Imaginería' => 'Imaginería',
            'Decoración' => 'Decoración',
            '' => 'Todo el catálogo',
        ];

        return view('admin.home-custom', compact('config', 'productos', 'filtrosDisponibles'));
    }

    /**
     * Guarda las tarjetas de Especialidades / Imágenes estáticas del inicio.
     */
    public function updateCategorias(Request $request): RedirectResponse
    {
        $request->validate([
            'cat_tag' => 'nullable|string|max:120',
            'cat_titulo' => 'required|string|max:160',
            'categorias' => 'nullable|array',
            'categorias.*.nombre' => 'required|string|max:100',
            'categorias.*.filtro' => 'nullable|string|max:60',
            'categorias.*.subtitulo' => 'nullable|string|max:260',
            'categorias.*.badge' => 'nullable|string|max:50',
            'categorias.*.imagen' => 'nullable|string|max:500',
            'categoria_imagenes.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        HomeSetting::setSection('categorias_section', [
            'visible' => $request->boolean('cat_visible'),
            'tag' => trim((string) $request->input('cat_tag', 'Herencia Viva')),
            'titulo' => trim((string) $request->input('cat_titulo', 'Especialidades de Nuestra Tierra')),
        ]);

        $items = [];
        $rawCats = $request->input('categorias', []);
        $files = $request->file('categoria_imagenes', []);

        foreach ($rawCats as $idx => $cat) {
            if (! empty($cat['_eliminar'])) {
                continue;
            }

            $imagen = trim((string) ($cat['imagen'] ?? ''));

            if (isset($files[$idx]) && $files[$idx] instanceof UploadedFile && $files[$idx]->isValid()) {
                $imagen = $this->guardarImagenLocal($files[$idx], 'cat');
            }

            if ($imagen === '') {
                $imagen = 'https://images.unsplash.com/photo-1590736969955-71cc94801759?auto=format&fit=crop&w=800&q=80';
            }

            $items[] = [
                'nombre' => trim((string) $cat['nombre']),
                'filtro' => trim((string) ($cat['filtro'] ?? '')),
                'subtitulo' => trim((string) ($cat['subtitulo'] ?? '')),
                'badge' => trim((string) ($cat['badge'] ?? '')),
                'imagen' => $imagen,
                'activo' => ! empty($cat['activo']),
            ];
        }

        HomeSetting::setSection('categorias', $items);

        return redirect()
            ->route('admin.home_custom.index', ['tab' => 'categorias'])
            ->with('success', 'Tarjetas e imágenes de «Especialidades de Nuestra Tierra» actualizadas correctamente.');
    }

    /**
     * Guarda la configuración del Carrusel Principal (Hero Slider) y la Vitrina de Obras.
     */
    public function updateCarrusel(Request $request): RedirectResponse
    {
        $request->validate([
            'hero_modo' => 'required|in:auto,mixed,custom_only',
            'hero_producto_ids' => 'nullable|array',
            'hero_producto_ids.*' => 'integer|exists:productos,id',
            'custom_slides' => 'nullable|array',
            'custom_slides.*.titulo' => 'required|string|max:160',
            'custom_slides.*.badge' => 'nullable|string|max:80',
            'custom_slides.*.subtitulo' => 'nullable|string|max:320',
            'custom_slides.*.boton_texto' => 'nullable|string|max:60',
            'custom_slides.*.boton_url' => 'nullable|string|max:255',
            'custom_slides.*.imagen' => 'nullable|string|max:500',
            'slide_imagenes.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'vitrina_tag' => 'nullable|string|max:120',
            'vitrina_titulo' => 'required|string|max:160',
            'vitrina_subtitulo' => 'nullable|string|max:360',
        ]);

        $customSlides = [];
        $rawSlides = $request->input('custom_slides', []);
        $files = $request->file('slide_imagenes', []);

        foreach ($rawSlides as $idx => $s) {
            if (! empty($s['_eliminar'])) {
                continue;
            }

            $imagen = trim((string) ($s['imagen'] ?? ''));
            if (isset($files[$idx]) && $files[$idx] instanceof UploadedFile && $files[$idx]->isValid()) {
                $imagen = $this->guardarImagenLocal($files[$idx], 'hero');
            }

            $customSlides[] = [
                'badge' => trim((string) ($s['badge'] ?? '✨ Promoción Especial')),
                'titulo' => trim((string) $s['titulo']),
                'subtitulo' => trim((string) ($s['subtitulo'] ?? '')),
                'boton_texto' => trim((string) ($s['boton_texto'] ?? 'Explorar Catálogo')),
                'boton_url' => trim((string) ($s['boton_url'] ?? '/catalogo')),
                'imagen' => $imagen,
                'activo' => ! empty($s['activo']),
            ];
        }

        $productoIds = array_values(array_map('intval', $request->input('hero_producto_ids', [])));

        HomeSetting::setSection('hero', [
            'visible' => $request->boolean('hero_visible'),
            'modo' => $request->input('hero_modo', 'auto'),
            'producto_ids' => $productoIds,
            'custom_slides' => $customSlides,
        ]);

        HomeSetting::setSection('vitrina', [
            'visible' => $request->boolean('vitrina_visible'),
            'tag' => trim((string) $request->input('vitrina_tag', 'Vitrina en Vivo · Cusco a tu Hogar')),
            'titulo' => trim((string) $request->input('vitrina_titulo', 'Todas las Obras & Ofertas Especiales')),
            'subtitulo' => trim((string) $request->input('vitrina_subtitulo', '')),
        ]);

        return redirect()
            ->route('admin.home_custom.index', ['tab' => 'carrusel'])
            ->with('success', 'Carrusel principal y vitrina de inicio actualizados correctamente.');
    }

    /**
     * Gestor rápido de promociones y descuentos de los productos mostrados en inicio y catálogo.
     */
    public function updatePromociones(Request $request): RedirectResponse
    {
        $request->validate([
            'promos' => 'nullable|array',
            'promos.*.descuento_porcentaje' => 'nullable|integer|min:0|max:90',
            'promos.*.etiqueta_promocion' => 'nullable|string|max:60',
        ]);

        $promos = $request->input('promos', []);
        $actualizados = 0;

        foreach ($promos as $prodId => $data) {
            $producto = Producto::find((int) $prodId);
            if (! $producto) {
                continue;
            }

            $enOferta = ! empty($data['en_oferta']);
            $porcentaje = max(0, min(90, (int) ($data['descuento_porcentaje'] ?? 0)));
            $etiqueta = trim((string) ($data['etiqueta_promocion'] ?? ''));

            if ($enOferta) {
                if ($porcentaje <= 0) {
                    $porcentaje = 15;
                }
                $precioOferta = round((float) $producto->precio * (1 - ($porcentaje / 100)), 2);
                $producto->update([
                    'en_oferta' => true,
                    'descuento_porcentaje' => $porcentaje,
                    'precio_oferta' => $precioOferta,
                    'etiqueta_promocion' => $etiqueta !== '' ? $etiqueta : 'Oferta Especial',
                ]);
            } else {
                $producto->update([
                    'en_oferta' => false,
                    'descuento_porcentaje' => null,
                    'precio_oferta' => null,
                    'etiqueta_promocion' => null,
                ]);
            }

            $actualizados++;
        }

        Cache::forget('catalogo_conteo_categorias_v2');

        return redirect()
            ->route('admin.home_custom.index', ['tab' => 'promociones'])
            ->with('success', "Promociones actualizadas en {$actualizados} piezas del catálogo y reflejadas en el Inicio.");
    }

    /**
     * Guarda la barra superior de anuncios, banner promocional extra y textos/visibilidad de secciones.
     */
    public function updateGeneral(Request $request): RedirectResponse
    {
        $request->validate([
            'ann_highlight' => 'nullable|string|max:140',
            'ann_message' => 'nullable|string|max:240',
            'ann_right_1' => 'nullable|string|max:100',
            'ann_right_2' => 'nullable|string|max:100',
            'promo_badge' => 'nullable|string|max:80',
            'promo_titulo' => 'nullable|string|max:160',
            'promo_subtitulo' => 'nullable|string|max:300',
            'promo_boton_texto' => 'nullable|string|max:60',
            'promo_boton_url' => 'nullable|string|max:255',
            'promo_imagen' => 'nullable|string|max:500',
            'promo_imagen_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'modelo_tag' => 'nullable|string|max:100',
            'modelo_titulo' => 'nullable|string|max:160',
            'modelo_subtitulo' => 'nullable|string|max:320',
            'dest_tag' => 'nullable|string|max:100',
            'dest_titulo' => 'nullable|string|max:160',
            'dest_subtitulo' => 'nullable|string|max:260',
            'dest_cantidad' => 'nullable|integer|min:3|max:12',
            'com_tag' => 'nullable|string|max:100',
            'com_titulo' => 'nullable|string|max:160',
        ]);

        HomeSetting::setSection('announcement', [
            'visible' => $request->boolean('ann_visible'),
            'highlight' => trim((string) $request->input('ann_highlight', '')),
            'message' => trim((string) $request->input('ann_message', '')),
            'right_1' => trim((string) $request->input('ann_right_1', '')),
            'right_2' => trim((string) $request->input('ann_right_2', '')),
        ]);

        $promoImagen = trim((string) $request->input('promo_imagen', ''));
        if ($request->hasFile('promo_imagen_file') && $request->file('promo_imagen_file')->isValid()) {
            $promoImagen = $this->guardarImagenLocal($request->file('promo_imagen_file'), 'banner');
        }

        HomeSetting::setSection('promo_banner', [
            'visible' => $request->boolean('promo_visible'),
            'badge' => trim((string) $request->input('promo_badge', '')),
            'titulo' => trim((string) $request->input('promo_titulo', '')),
            'subtitulo' => trim((string) $request->input('promo_subtitulo', '')),
            'boton_texto' => trim((string) $request->input('promo_boton_texto', 'Ver Ofertas →')),
            'boton_url' => trim((string) $request->input('promo_boton_url', '/catalogo?categoria=Ofertas')),
            'imagen' => $promoImagen,
        ]);

        HomeSetting::setSection('modelo', [
            'visible' => $request->boolean('modelo_visible'),
            'tag' => trim((string) $request->input('modelo_tag', 'Modelo Innovador')),
            'titulo' => trim((string) $request->input('modelo_titulo', '¿Cómo Funciona el Portal del Artesano?')),
            'subtitulo' => trim((string) $request->input('modelo_subtitulo', '')),
        ]);

        HomeSetting::setSection('destacados', [
            'visible' => $request->boolean('dest_visible'),
            'tag' => trim((string) $request->input('dest_tag', 'Selección Curada')),
            'titulo' => trim((string) $request->input('dest_titulo', 'Obras Maestras Recientes')),
            'subtitulo' => trim((string) $request->input('dest_subtitulo', '')),
            'cantidad' => (int) $request->input('dest_cantidad', 6),
        ]);

        HomeSetting::setSection('comunidades', [
            'visible' => $request->boolean('com_visible'),
            'tag' => trim((string) $request->input('com_tag', 'Creadores de Identidad')),
            'titulo' => trim((string) $request->input('com_titulo', 'Maestros de los Barrios y Comunidades')),
        ]);

        return redirect()
            ->route('admin.home_custom.index', ['tab' => 'general'])
            ->with('success', 'Barra de anuncios, banner promocional y secciones del inicio actualizados correctamente.');
    }

    /**
     * Restaura todos los textos, imágenes y ajustes del Inicio a sus valores por defecto.
     */
    public function restaurar(): RedirectResponse
    {
        HomeSetting::resetAll();

        return redirect()
            ->route('admin.home_custom.index')
            ->with('success', 'La personalización del Inicio fue restaurada a los valores predeterminados.');
    }

    /**
     * Guarda una imagen subida en public/uploads/home y devuelve su ruta relativa web.
     */
    protected function guardarImagenLocal(UploadedFile $file, string $prefijo): string
    {
        $dir = public_path('uploads/home');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $nombre = $prefijo.'_'.now()->format('Ymd_His').'_'.Str::random(6).'.'.$ext;
        $file->move($dir, $nombre);

        return '/uploads/home/'.$nombre;
    }
}
