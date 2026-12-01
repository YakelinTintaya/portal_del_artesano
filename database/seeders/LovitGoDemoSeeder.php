<?php

namespace Database\Seeders;

use App\Models\Artesano;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LovitGoDemoSeeder extends Seeder
{
    /**
     * Semillas oficiales del Portal del Artesano Cusco:
     * Cuentas demo 1-click, flota de reparto express, talleres pendientes y piezas para curaduría HUB.
     */
    public function run(): void
    {
        // Limpieza segura de cuentas legacy desactivando temporalmente foreign keys
        try {
            DB::statement('PRAGMA foreign_keys = OFF;');
            User::where('correo', 'like', '%@lovitgo.test')->orWhere('email', 'like', '%@lovitgo.test')->delete();
            DB::statement('PRAGMA foreign_keys = ON;');
        } catch (\Throwable $e) {
            // Si no es sqlite o falla el pragma, continuar sin interrumpir el despliegue
        }

        // 1. 🛡️ Administrador del HUB Central Cusco
        $admin = User::firstOrCreate(
            ['correo' => 'admin@portalartesano.pe'],
            [
                'nombre' => 'Carlos',
                'apellido' => 'Mendoza Farfán',
                'name' => 'Carlos Mendoza Farfán',
                'email' => 'admin@portalartesano.pe',
                'telefono' => '+51 984 112 233',
                'direccion' => 'HUB Logístico Regional Cusco, Av. El Sol 450, Wanchaq',
                'password' => Hash::make('secret123'),
                'rol' => 'admin_hub',
            ]
        );
        if ($admin->rol !== 'admin_hub') {
            $admin->update(['rol' => 'admin_hub', 'password' => Hash::make('secret123')]);
        }

        // 2. 🏛️ Maestro Artesano Titular: Don Edwin Quispe
        $userEdwin = User::firstOrCreate(
            ['correo' => 'edwin@portalartesano.pe'],
            [
                'nombre' => 'Edwin',
                'apellido' => 'Quispe Huallpa',
                'name' => 'Edwin Quispe Huallpa',
                'email' => 'edwin@portalartesano.pe',
                'telefono' => '+51 984 556 789',
                'direccion' => 'Galería Artesanal Marqués N° 238, Centro Histórico de Cusco',
                'password' => Hash::make('secret123'),
                'rol' => 'artesano',
            ]
        );
        if ($userEdwin->rol !== 'artesano') {
            $userEdwin->update(['rol' => 'artesano', 'password' => Hash::make('secret123')]);
        }

        $artesanoEdwin = Artesano::firstOrCreate(
            ['user_id' => $userEdwin->id],
            [
                'nombre' => 'Edwin',
                'apellido' => 'Quispe Huallpa',
                'direccion_arte' => 'Galería Marqués N° 238, Cusco',
                'telefono' => '+51 984 556 789',
                'historia_taller' => 'Con más de 28 años de trayectoria en el Centro Histórico de Cusco, Don Edwin Quispe lidera una red cooperativa que une a caficultores de La Convención con maestros chocolateros y tejedores tradicionales.',
                'foto_perfil' => 'https://picsum.photos/seed/edwin-artesano/400/400',
                'estado_validacion' => true,
            ]
        );

        // 3. 🛍️ Cliente Turista / Comprador Internacional
        $cliente = User::firstOrCreate(
            ['correo' => 'turista@gmail.com'],
            [
                'nombre' => 'Sophie',
                'apellido' => 'Laurent',
                'name' => 'Sophie Laurent',
                'email' => 'turista@gmail.com',
                'telefono' => '+33 6 12 34 56 78',
                'direccion' => 'Calle Santa Catalina Ancha 340, Dpto 2B, Cusco',
                'password' => Hash::make('secret123'),
                'rol' => 'cliente',
            ]
        );
        if ($cliente->rol !== 'cliente') {
            $cliente->update(['rol' => 'cliente', 'password' => Hash::make('secret123')]);
        }

        // 4. 🛵 Repartidor Express Cusco: Brayan Condori
        $repartidorUser = User::firstOrCreate(
            ['correo' => 'repartidor@portalartesano.pe'],
            [
                'nombre' => 'Brayan',
                'apellido' => 'Condori',
                'name' => 'Brayan Condori',
                'email' => 'repartidor@portalartesano.pe',
                'telefono' => '+51 984 771 234',
                'direccion' => 'Av. De la Cultura 1250, Cusco',
                'password' => Hash::make('secret123'),
                'rol' => 'repartidor',
            ]
        );
        if ($repartidorUser->rol !== 'repartidor') {
            $repartidorUser->update(['rol' => 'repartidor', 'password' => Hash::make('secret123')]);
        }

        $repartidorPerfil = Repartidor::firstOrCreate(
            ['user_id' => $repartidorUser->id],
            [
                'tipo_vehiculo' => 'motocicleta',
                'placa' => 'CU-8921',
                'telefono_contacto' => '+51 984 771 234',
                'disponible' => true,
                'estado' => 'activo',
                'latitud' => -13.5168,
                'longitud' => -71.9785,
                'total_entregas' => 12,
                'ganancias_acumuladas' => 180.00,
            ]
        );
        $repartidorPerfil->update(['disponible' => true]);

        // Reparar referencias huérfanas tras limpieza de cuentas legacy
        $validUserIds = User::pluck('id');
        Pedido::whereNotIn('cliente_id', $validUserIds)->update(['cliente_id' => $cliente->id]);
        Pedido::whereNotNull('repartidor_id')->whereNotIn('repartidor_id', $validUserIds)->update(['repartidor_id' => $repartidorUser->id]);
        Repartidor::whereNotIn('user_id', $validUserIds)->delete();

        // 5. 📦 Pedidos de Muestra para el Repartidor
        $productoMuestra = Producto::where('aprobado_hub', true)->first();

        // 5.1 Pedido Disponible en Radar para Aceptar
        $pedidoDisponible = Pedido::firstOrCreate(
            ['codigo_seguimiento' => 'REP-CUSCO-EXPRESS01'],
            [
                'cliente_id' => $cliente->id,
                'repartidor_id' => null,
                'cant_producto' => 1,
                'direccion_envio' => 'Calle Santa Catalina Ancha 340, Centro Histórico, Cusco',
                'pais_destino' => 'Perú',
                'tipo_envio' => 'Local Express Cusco',
                'envoltura_regalo' => true,
                'mensaje_regalo' => 'Con todo el aprecio desde Cusco, una obra auténtica de nuestros maestros artesanos.',
                'subtotal' => 280.00,
                'comision_curaduria_hub' => 16.80, // 6%
                'costo_envio' => 15.00,
                'total' => 311.80,
                'estado_pedido' => 'confirmado_artesano',
                'pin_recojo' => '4821',
                'notas' => 'Tocar timbre 2B. Paquete frágil de cerámica vidriada.',
            ]
        );

        if ($productoMuestra && ! $pedidoDisponible->productos()->exists()) {
            $pedidoDisponible->productos()->attach([
                $productoMuestra->id => ['cantidad' => 1, 'precio_unitario_historico' => $productoMuestra->precio ?: 280.00],
            ]);
        }

        // 5.2 Pedido Histórico Entregado con Evidencia Fotográfica
        $pedidoHistorial = Pedido::firstOrCreate(
            ['codigo_seguimiento' => 'REP-CUSCO-HIST01'],
            [
                'cliente_id' => $cliente->id,
                'repartidor_id' => $repartidorUser->id,
                'cant_producto' => 1,
                'direccion_envio' => 'Av. Pardo 840, Wanchaq, Cusco',
                'pais_destino' => 'Perú',
                'tipo_envio' => 'Local Express Cusco',
                'envoltura_regalo' => false,
                'subtotal' => 160.00,
                'comision_curaduria_hub' => 9.60, // 6%
                'costo_envio' => 15.00,
                'total' => 184.60,
                'estado_pedido' => 'entregado',
                'pin_recojo' => '1024',
                'prueba_entrega_url' => 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?auto=format&fit=crop&w=600&q=80',
                'asignada_en' => now()->subHours(4),
                'recogida_en' => now()->subHours(3),
                'entregada_en' => now()->subHours(2),
                'notas' => 'Entregado conforme en recepción del hotel.',
            ]
        );

        if ($productoMuestra && ! $pedidoHistorial->productos()->exists()) {
            $pedidoHistorial->productos()->attach([
                $productoMuestra->id => ['cantidad' => 1, 'precio_unitario_historico' => $productoMuestra->precio ?: 160.00],
            ]);
        }

        // 5.3 Conversación Demo en Vivo: Cliente ↔ Repartidor
        $convRepartidor = Conversacion::firstOrCreate(
            [
                'cliente_id' => $cliente->id,
                'repartidor_id' => $repartidorUser->id,
                'pedido_id' => $pedidoHistorial->id,
            ],
            [
                'artesano_id' => null,
                'tipo' => 'cliente_repartidor',
                'asunto' => "Coordinación de entrega Pedido #{$pedidoHistorial->id} ({$pedidoHistorial->codigo_seguimiento})",
                'categoria_consulta' => 'Coordinación de Entrega Express',
                'estado' => 'abierto',
                'ultimo_mensaje_at' => now()->subMinutes(15),
            ]
        );

        if (! $convRepartidor->mensajes()->exists()) {
            Mensaje::create([
                'conversacion_id' => $convRepartidor->id,
                'remitente_id' => $cliente->id,
                'mensaje' => 'Hola Brayan, ya estoy en recepción del hotel en Av. Pardo 840 esperando la pieza artesanal.',
                'leido' => true,
                'created_at' => now()->subMinutes(20),
            ]);

            Mensaje::create([
                'conversacion_id' => $convRepartidor->id,
                'remitente_id' => $repartidorUser->id,
                'mensaje' => '¡Perfecto Sophie! Estoy a 3 minutos en motocicleta (placa CU-8921), enseguida subo con el paquete certificado.',
                'leido' => false,
                'created_at' => now()->subMinutes(15),
            ]);

            $convRepartidor->actualizarResumenHub();
        }

        // 6. 🏛️ Talleres Pendientes de Validación por el HUB (Para que el Admin los pueda auditar)
        $userPendiente = User::firstOrCreate(
            ['correo' => 'eusebio.quispe@artesano.pe'],
            [
                'nombre' => 'Eusebio',
                'apellido' => 'Quispe Canchis',
                'name' => 'Eusebio Quispe Canchis',
                'email' => 'eusebio.quispe@artesano.pe',
                'telefono' => '+51 984 662 101',
                'direccion' => 'Comunidad Alfarera de Raqchi, Canchis, Cusco',
                'password' => Hash::make('secret123'),
                'rol' => 'artesano',
            ]
        );

        $artesanoPendiente = Artesano::firstOrCreate(
            ['user_id' => $userPendiente->id],
            [
                'nombre' => 'Eusebio',
                'apellido' => 'Quispe Canchis',
                'direccion_arte' => 'Comunidad Tradicional de Raqchi, Canchis, Cusco',
                'telefono' => '+51 984 662 101',
                'historia_taller' => 'Maestro alfarero de Raqchi heredero de la técnica incaica del templo de Wiracocha. Modela vasijas ceremoniales con arcilla volcánica roja.',
                'foto_perfil' => 'https://picsum.photos/seed/eusebio-artesano/400/400',
                'estado_validacion' => false,
            ]
        );
        $artesanoPendiente->update(['estado_validacion' => false]);

        $userLucia = User::firstOrCreate(
            ['correo' => 'lucia.cardenas@artesano.pe'],
            [
                'nombre' => 'Lucía',
                'apellido' => 'Cárdenas Ttito',
                'name' => 'Lucía Cárdenas Ttito',
                'email' => 'lucia.cardenas@artesano.pe',
                'telefono' => '+51 984 990 412',
                'direccion' => 'Asociación de Tejedoras de Chinchero, Valle Sagrado, Cusco',
                'password' => Hash::make('secret123'),
                'rol' => 'artesano',
            ]
        );

        $artesanoLucia = Artesano::firstOrCreate(
            ['user_id' => $userLucia->id],
            [
                'nombre' => 'Lucía',
                'apellido' => 'Cárdenas Ttito',
                'direccion_arte' => 'Comunidad de Chinchero, Valle Sagrado, Cusco',
                'telefono' => '+51 984 990 412',
                'historia_taller' => 'Guardiana de la tintura natural con cochinilla, qolle y chilca. Su telar de cintura produce chumpis y llicllas con iconografía incaica pura.',
                'foto_perfil' => 'https://picsum.photos/seed/lucia-chinchero/400/400',
                'estado_validacion' => false,
            ]
        );
        $artesanoLucia->update(['estado_validacion' => false]);

        // 7. 🎨 Piezas Pendientes de Curaduría por el HUB (Para que el Admin las pueda aprobar/rechazar)
        if ($artesanoEdwin) {
            $p1 = Producto::firstOrCreate(
                ['certificado_autenticidad_codigo' => 'CERT-DEMO-CHONTA01'],
                [
                    'artesano_id' => $artesanoEdwin->id,
                    'nombre_prod' => 'Vaso Ceremonial Kero Tallado en Chonta',
                    'descripcion_prod' => 'Tallado a mano en madera noble de chonta con motivos incaicos de la fiesta del Inti Raymi.',
                    'categoria' => 'Decoración',
                    'subtipo' => 'Artesanía en Madera',
                    'precio' => 140.00,
                    'stock' => 5,
                    'tamano' => '22 cm alto',
                    'colores' => 'Madera oscura natural',
                    'puntuacion' => 5.00,
                    'materiales_origen' => 'Madera de chonta amazónica sostenible y cera de abeja silvestre',
                    'aprobado_hub' => false,
                    'imagen_url' => 'https://images.unsplash.com/photo-1578749556568-bc2c40e68b61?auto=format&fit=crop&w=800&q=80',
                ]
            );
            $p1->update(['aprobado_hub' => false]);

            $p2 = Producto::firstOrCreate(
                ['certificado_autenticidad_codigo' => 'CERT-DEMO-PECTORAL01'],
                [
                    'artesano_id' => $artesanoEdwin->id,
                    'nombre_prod' => 'Pectoral Sacro en Plata 950 y Turquesa Andina',
                    'descripcion_prod' => 'Joya de arte sacro labrada a mano con repujado tradicional cusqueño e incrustaciones de turquesa natural.',
                    'categoria' => 'Platería',
                    'subtipo' => 'Joyería de Autor',
                    'precio' => 320.00,
                    'stock' => 2,
                    'tamano' => '8 x 12 cm',
                    'colores' => 'Plata 950 brillante y Azul turquesa',
                    'puntuacion' => 5.00,
                    'materiales_origen' => 'Plata peruana 950 ley certificada y piedra turquesa pulida',
                    'aprobado_hub' => false,
                    'imagen_url' => 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=800&q=80',
                ]
            );
            $p2->update(['aprobado_hub' => false]);
        }
    }
}
