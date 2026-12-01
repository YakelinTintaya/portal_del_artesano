<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 0. Flexibilizar ENUMs en MySQL si es necesario para soportar 'repartidor', 'asignado_repartidor' y 'en_camino'
        try {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE users MODIFY COLUMN rol VARCHAR(50) NOT NULL DEFAULT 'cliente'");
                DB::statement("ALTER TABLE pedidos MODIFY COLUMN estado_pedido VARCHAR(50) NOT NULL DEFAULT 'pendiente'");
            }
        } catch (\Throwable $e) {
            // Ignorar si ya fue modificado o en SQLite
        }

        // 1. Tabla de Repartidores (LovitRider / Courier Cusco)
        if (! Schema::hasTable('repartidores')) {
            Schema::create('repartidores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('tipo_vehiculo', 50)->default('motocicleta'); // motocicleta, bicicleta, auto
                $table->string('placa', 20)->nullable();
                $table->string('telefono_contacto', 30)->nullable();
                $table->boolean('disponible')->default(true);
                $table->string('estado', 30)->default('activo'); // activo, suspendido, inactivo
                $table->decimal('latitud', 10, 7)->default(-13.5168); // Cusco centro
                $table->decimal('longitud', 10, 7)->default(-71.9785);
                $table->integer('total_entregas')->default(0);
                $table->decimal('ganancias_acumuladas', 10, 2)->default(0.00);
                $table->timestamps();
            });
        }

        // 2. Columnas en pedidos para trazabilidad del repartidor y PIN de recojo
        Schema::table('pedidos', function (Blueprint $table) {
            if (! Schema::hasColumn('pedidos', 'repartidor_id')) {
                $table->foreignId('repartidor_id')->nullable()->after('cliente_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pedidos', 'pin_recojo')) {
                $table->string('pin_recojo', 10)->nullable()->after('estado_pedido');
            }
            if (! Schema::hasColumn('pedidos', 'prueba_entrega_url')) {
                $table->string('prueba_entrega_url')->nullable()->after('pin_recojo');
            }
            if (! Schema::hasColumn('pedidos', 'asignada_en')) {
                $table->timestamp('asignada_en')->nullable()->after('prueba_entrega_url');
            }
            if (! Schema::hasColumn('pedidos', 'recogida_en')) {
                $table->timestamp('recogida_en')->nullable()->after('asignada_en');
            }
            if (! Schema::hasColumn('pedidos', 'entregada_en')) {
                $table->timestamp('entregada_en')->nullable()->after('recogida_en');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['repartidor_id']);
            $table->dropColumn([
                'repartidor_id',
                'pin_recojo',
                'prueba_entrega_url',
                'asignada_en',
                'recogida_en',
                'entregada_en',
            ]);
        });

        Schema::dropIfExists('repartidores');
    }
};
