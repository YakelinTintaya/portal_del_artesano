<?php

namespace App\Http\Controllers;

use App\Models\Artesano;
use App\Models\HomeSetting;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public const CATEGORIAS_OFICIALES = [
        'Textiles' => 'Lana de alpaca, tejidos planos y tintes naturales',
        'Platería' => 'Plata 950 y orfebrería tradicional de San Blas',
        'Cerámica' => 'Arcilla cusqueña, policromía andina y piezas ceremoniales',
        'Imaginería' => 'Esculturas sacras, retablos y arte tradicional cusqueño',
        'Decoración' => 'Piezas decorativas andinas, tapices y arte utilitario',
    ];

    /**
     * Normaliza el nombre de la categoría para delimitar estrictamente los productos visibles.
     */
    protected function normalizarCategoria(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }
        $clean = mb_strtolower(trim($raw));
        $mapa = [
            'textiles' => 'Textiles',
            'textil' => 'Textiles',
            'platería' => 'Platería',
            'plateria' => 'Platería',
            'cerámica' => 'Cerámica',
            'ceramica' => 'Cerámica',
            'imaginería' => 'Imaginería',
            'imagineria' => 'Imaginería',
            'decoración' => 'Decoración',
            'decoracion' => 'Decoración',
            'ofertas' => 'Ofertas',
            'oferta' => 'Ofertas',
            'promociones' => 'Ofertas',
            'descuentos' => 'Ofertas',
        ];

        return $mapa[$clean] ?? trim($raw);
    }

    /**
     * Obtiene conteos por categoría en una sola consulta SQL agrupada + caché (Optimización SQL).
     *
     * @return array<string, int>
     */
    protected function obtenerConteoPorCategoria(): array
    {
        return Cache::remember('catalogo_conteo_categorias_v2', 300, function () {
            $filas = Producto::query()
                ->join('artesanos', 'artesanos.id', '=', 'productos.artesano_id')
                ->where('productos.aprobado_hub', true)
                ->where('artesanos.estado_validacion', true)
                ->select(
                    'productos.categoria',
                    DB::raw('COUNT(*) as total'),
                    DB::raw('SUM(CASE WHEN productos.en_oferta = 1 THEN 1 ELSE 0 END) as total_ofertas')
                )
                ->groupBy('productos.categoria')
                ->get();

            $conteos = [
                'todas' => 0,
                'Textiles' => 0,
                'Platería' => 0,
                'Cerámica' => 0,
                'Imaginería' => 0,
                'Decoración' => 0,
                'Ofertas' => 0,
            ];

            foreach ($filas as $f) {
                $cat = $f->categoria;
                $total = (int) $f->total;
                $conteos['todas'] += $total;
                $conteos['Ofertas'] += (int) $f->total_ofertas;
                if (isset($conteos[$cat])) {
                    $conteos[$cat] = $total;
                }
            }

            return $conteos;
        });
    }

    /**
     * Vista de bienvenida / Home del Portal del Artesano.
     */
    public function home(): View
    {
        // Consulta optimizada con Eager Loading y columnas necesarias + caché de 2 min
        $todosLosProductos = Producto::aprobados()
            ->with(['artesano:id,nombre,apellido,direccion_arte,estado_validacion'])
            ->select([
                'id', 'artesano_id', 'nombre_prod', 'descripcion_prod', 'categoria',
                'precio', 'en_oferta', 'precio_oferta', 'descuento_porcentaje',
                'etiqueta_promocion', 'stock', 'tamano', 'puntuacion',
                'materiales_origen', 'imagen_url', 'aprobado_hub', 'created_at',
            ])
            ->orderByDesc('en_oferta')
            ->orderByDesc('puntuacion')
            ->get();

        $homeConfig = HomeSetting::getConfig();

        // Diapositivas personalizadas (Banners del Admin CMS)
        $heroModo = $homeConfig['hero']['modo'] ?? 'auto';
        $heroCustomSlides = collect($homeConfig['hero']['custom_slides'] ?? [])
            ->filter(fn ($s) => ($s['activo'] ?? true) && ! empty($s['titulo']))
            ->values();

        // Diapositivas de productos para el Carrusel Principal del Hero
        $selectedIds = $homeConfig['hero']['producto_ids'] ?? [];
        if (! empty($selectedIds)) {
            $heroSlides = $todosLosProductos
                ->whereIn('id', $selectedIds)
                ->sortBy(fn ($p) => array_search($p->id, $selectedIds, true))
                ->values();
        } else {
            $ofertas = $todosLosProductos->where('en_oferta', true)->take(3);
            $regulares = $todosLosProductos->where('en_oferta', false)->take(3);
            $heroSlides = $ofertas->merge($regulares)->values();
        }

        if ($heroModo === 'custom_only' && $heroCustomSlides->isNotEmpty()) {
            $heroSlides = collect();
        } elseif ($heroModo === 'auto') {
            $heroCustomSlides = collect();
        }

        $destacadosCantidad = max(3, min(12, (int) ($homeConfig['destacados']['cantidad'] ?? 6)));
        $destacados = $todosLosProductos->take($destacadosCantidad);

        $artesanosDestacados = Artesano::where('estado_validacion', true)
            ->select(['id', 'user_id', 'nombre', 'apellido', 'direccion_arte', 'historia_taller', 'foto_perfil', 'estado_validacion'])
            ->withCount(['productos' => fn ($q) => $q->where('aprobado_hub', true)])
            ->take(3)
            ->get();

        $categorias = array_values(array_filter(
            $homeConfig['categorias'] ?? [],
            fn ($cat) => $cat['activo'] ?? true
        ));

        return view('home', compact(
            'heroCustomSlides',
            'heroSlides',
            'todosLosProductos',
            'destacados',
            'artesanosDestacados',
            'categorias',
            'homeConfig'
        ));
    }

    /**
     * Catálogo público con delimitación estricta por categoría y soporte AJAX/JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Producto::aprobados()
            ->with(['artesano:id,nombre,apellido,direccion_arte,estado_validacion'])
            ->select([
                'id', 'artesano_id', 'nombre_prod', 'descripcion_prod', 'categoria',
                'subtipo', 'precio', 'en_oferta', 'precio_oferta', 'descuento_porcentaje',
                'etiqueta_promocion', 'stock', 'tamano', 'puntuacion',
                'materiales_origen', 'certificado_autenticidad_codigo', 'imagen_url',
                'aprobado_hub', 'created_at',
            ]);

        // Búsqueda por término (nombre, descripción, materiales o nombre del artesano)
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('nombre_prod', 'like', "%{$term}%")
                    ->orWhere('descripcion_prod', 'like', "%{$term}%")
                    ->orWhere('materiales_origen', 'like', "%{$term}%")
                    ->orWhereHas('artesano', function ($qa) use ($term) {
                        $qa->where('nombre', 'like', "%{$term}%")
                            ->orWhere('apellido', 'like', "%{$term}%")
                            ->orWhere('direccion_arte', 'like', "%{$term}%");
                    });
            });
        }

        // Delimitación estricta por categoría oficial o sección de ofertas
        $categoriaActiva = 'todas';
        if ($request->filled('categoria') && mb_strtolower(trim((string) $request->input('categoria'))) !== 'todas') {
            $catNorm = $this->normalizarCategoria((string) $request->input('categoria'));
            if ($catNorm === 'Ofertas') {
                $query->where('en_oferta', true);
                $categoriaActiva = 'Ofertas';
            } elseif (array_key_exists($catNorm, self::CATEGORIAS_OFICIALES)) {
                $query->where('categoria', $catNorm);
                $categoriaActiva = $catNorm;
            } else {
                // Categoría desconocida: no mezclar productos de otras categorías
                $query->whereRaw('1 = 0');
                $categoriaActiva = $catNorm ?? 'todas';
            }
        }

        if ($request->boolean('ofertas')) {
            $query->where('en_oferta', true);
            $categoriaActiva = 'Ofertas';
        }

        // Filtro por tamaño
        if ($request->filled('tamano') && $request->input('tamano') !== 'todos') {
            $query->where('tamano', $request->input('tamano'));
        }

        // Filtro por rango de precio
        if ($request->filled('precio_min')) {
            $query->where('precio', '>=', (float) $request->input('precio_min'));
        }

        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', (float) $request->input('precio_max'));
        }

        // Ordenamiento
        match ($request->input('sort')) {
            'precio_asc' => $query->orderBy('precio', 'asc'),
            'precio_desc' => $query->orderBy('precio', 'desc'),
            'puntuacion' => $query->orderByDesc('puntuacion'),
            default => $query->latest(),
        };

        $productos = $query->paginate(9)->withQueryString();
        $conteoCategorias = $this->obtenerConteoPorCategoria();

        // Si la petición es AJAX o solicita JSON, devolver formato estructurado para app.js
        if ($request->ajax() || $request->wantsJson() || $request->boolean('json')) {
            return response()->json([
                'status' => 'success',
                'categoria_activa' => $categoriaActiva,
                'count' => $productos->total(),
                'data' => $productos->items(),
                'pagination' => [
                    'current_page' => $productos->currentPage(),
                    'last_page' => $productos->lastPage(),
                    'per_page' => $productos->perPage(),
                    'total' => $productos->total(),
                ],
            ]);
        }

        $categorias = ['Textiles', 'Platería', 'Cerámica', 'Imaginería', 'Decoración', 'Ofertas'];
        $tamanos = ['Pequeño', 'Mediano', 'Grande', 'Único'];
        $categoriasInfo = self::CATEGORIAS_OFICIALES;

        return view('catalogo', compact('productos', 'categorias', 'tamanos', 'categoriaActiva', 'conteoCategorias', 'categoriasInfo'));
    }

    /**
     * Detalle de la pieza artesanal con ficha de trazabilidad cultural y desglose de comercio justo.
     */
    public function show(int $id): View
    {
        $producto = Producto::with(['artesano.user'])->findOrFail($id);

        // Delimitado estrictamente a la MISMA categoría para coherencia de catálogo
        $similares = Producto::aprobados()
            ->with(['artesano:id,nombre,apellido,direccion_arte'])
            ->where('id', '!=', $producto->id)
            ->where('categoria', $producto->categoria)
            ->orderByDesc('puntuacion')
            ->take(3)
            ->get();

        return view('producto-detalle', compact('producto', 'similares'));
    }

    /**
     * Directorio público de Talleres y Tiendas Artesanales Aliadas de Cusco.
     */
    public function talleresDirectorio(): View
    {
        $talleres = Artesano::where('estado_validacion', true)
            ->with(['productos' => function ($q) {
                $q->where('aprobado_hub', true)->take(4);
            }])
            ->withCount(['productos' => function ($q) {
                $q->where('aprobado_hub', true);
            }])
            ->get();

        return view('talleres', compact('talleres'));
    }
}
