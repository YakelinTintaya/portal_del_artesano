<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeSetting extends Model
{
    protected $table = 'home_settings';

    protected $fillable = ['clave', 'valor'];

    public const CACHE_KEY = 'portal_home_settings_v1';

    /**
     * Valores por defecto para todas las secciones personalizables del Inicio.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'announcement' => [
                'visible' => true,
                'highlight' => 'Envío Internacional Seguro desde Cusco:',
                'message' => 'Lleva el arte andino a tu país sin exceso de equipaje ni intermediarios.',
                'right_1' => '📍 HUB Acopio: San Blas - Cusco',
                'right_2' => '🛡️ Certificación Digital 100% Auténtica',
            ],
            'promo_banner' => [
                'visible' => false,
                'badge' => '✨ Campaña Especial Cusco',
                'titulo' => 'Envío Certificado con 20% de Descuento en Colección Andina',
                'subtitulo' => 'Descubre piezas únicas creadas a mano por maestros de San Blas, Pisac y Chinchero.',
                'boton_texto' => 'Ver Ofertas de Temporada →',
                'boton_url' => '/catalogo?categoria=Ofertas',
                'imagen' => '',
            ],
            'hero' => [
                'visible' => true,
                'modo' => 'auto', // auto | custom_only | mixed
                'producto_ids' => [], // si está vacío en modo auto, usa ofertas + regulares
                'custom_slides' => [],
            ],
            'vitrina' => [
                'visible' => true,
                'tag' => 'Vitrina en Vivo · Cusco a tu Hogar',
                'titulo' => 'Todas las Obras & Ofertas Especiales',
                'subtitulo' => 'Explora todas las creaciones de nuestros talleres cusqueños: piezas de colección a precio regular y selecciones con descuento y comercio justo garantizado.',
            ],
            'modelo' => [
                'visible' => true,
                'tag' => 'Modelo Innovador',
                'titulo' => '¿Cómo Funciona el Portal del Artesano?',
                'subtitulo' => 'Eliminamos los intermediarios abusivos y las limitaciones de equipaje para los viajeros, garantizando trazabilidad y autenticidad.',
            ],
            'categorias_section' => [
                'visible' => true,
                'tag' => 'Herencia Viva',
                'titulo' => 'Especialidades de Nuestra Tierra',
            ],
            'categorias' => [
                [
                    'nombre' => 'Ofertas & Promociones',
                    'filtro' => 'Ofertas',
                    'subtitulo' => 'Piezas maestras seleccionadas con descuento temporal y respeto irrestricto al comercio justo',
                    'imagen' => 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=800&q=80',
                    'badge' => 'Hasta -20%',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Textiles',
                    'filtro' => 'Textiles',
                    'subtitulo' => 'Lana de alpaca virgen, hilado a mano y tintes naturales de San Pedro y Chinchero',
                    'imagen' => 'https://images.unsplash.com/photo-1590736969955-71cc94801759?auto=format&fit=crop&w=800&q=80',
                    'badge' => '',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Platería',
                    'filtro' => 'Platería',
                    'subtitulo' => 'Plata 950 labrada a mano con técnicas virreinales del barrio de San Blas',
                    'imagen' => 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=800&q=80',
                    'badge' => '',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Cerámica',
                    'filtro' => 'Cerámica',
                    'subtitulo' => 'Arcilla cusqueña, policromía andina y réplicas ceremoniales de Pisac',
                    'imagen' => 'https://images.unsplash.com/photo-1578749556568-bc2c40e68b61?auto=format&fit=crop&w=800&q=80',
                    'badge' => '',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Imaginería',
                    'filtro' => 'Imaginería',
                    'subtitulo' => 'Esculturas tradicionales, Niños Manuelitos y arte sacro cusqueño',
                    'imagen' => 'https://images.unsplash.com/photo-1582738411706-bfc8e691d1c2?auto=format&fit=crop&w=800&q=80',
                    'badge' => '',
                    'activo' => true,
                ],
                [
                    'nombre' => 'Decoración',
                    'filtro' => 'Decoración',
                    'subtitulo' => 'Piezas decorativas andinas, tapices y arte utilitario para tu hogar',
                    'imagen' => 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38?auto=format&fit=crop&w=800&q=80',
                    'badge' => '',
                    'activo' => true,
                ],
            ],
            'destacados' => [
                'visible' => true,
                'tag' => 'Selección Curada',
                'titulo' => 'Obras Maestras Recientes',
                'subtitulo' => 'Piezas certificadas listas para envío nacional e internacional.',
                'cantidad' => 6,
            ],
            'comunidades' => [
                'visible' => true,
                'tag' => 'Creadores de Identidad',
                'titulo' => 'Maestros de los Barrios y Comunidades',
            ],
        ];
    }

    /**
     * Obtiene toda la configuración combinada con valores por defecto (con caché).
     *
     * @return array<string, mixed>
     */
    public static function getConfig(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $config = self::defaults();

            try {
                if (! Schema::hasTable('home_settings')) {
                    return $config;
                }

                $rows = self::query()->pluck('valor', 'clave');
                foreach ($rows as $clave => $raw) {
                    $decoded = json_decode((string) $raw, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        continue;
                    }

                    if ($clave === 'categorias' || $clave === 'hero_custom_slides') {
                        if ($clave === 'categorias' && is_array($decoded)) {
                            $config['categorias'] = $decoded;
                        }
                    } elseif (isset($config[$clave]) && is_array($config[$clave]) && is_array($decoded)) {
                        $config[$clave] = array_merge($config[$clave], $decoded);
                    } else {
                        $config[$clave] = $decoded;
                    }
                }
            } catch (\Throwable) {
                return $config;
            }

            return $config;
        });
    }

    /**
     * Guarda una sección de configuración y limpia la caché.
     */
    public static function setSection(string $clave, mixed $valor): void
    {
        self::updateOrCreate(
            ['clave' => $clave],
            ['valor' => json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Restaura todos los ajustes a sus valores de fábrica.
     */
    public static function resetAll(): void
    {
        if (Schema::hasTable('home_settings')) {
            self::query()->delete();
        }
        Cache::forget(self::CACHE_KEY);
    }
}
