<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            if (! Schema::hasColumn('pedidos', 'latitud_entrega')) {
                $table->decimal('latitud_entrega', 10, 7)->nullable()->after('direccion_envio');
            }
            if (! Schema::hasColumn('pedidos', 'longitud_entrega')) {
                $table->decimal('longitud_entrega', 10, 7)->nullable()->after('latitud_entrega');
            }
            if (! Schema::hasColumn('pedidos', 'google_maps_url')) {
                $table->string('google_maps_url', 500)->nullable()->after('longitud_entrega');
            }
            if (! Schema::hasColumn('pedidos', 'tipo_pago')) {
                $table->string('tipo_pago', 30)->default('completo')->after('total');
            }
            if (! Schema::hasColumn('pedidos', 'porcentaje_adelanto')) {
                $table->unsignedTinyInteger('porcentaje_adelanto')->default(100)->after('tipo_pago');
            }
            if (! Schema::hasColumn('pedidos', 'monto_adelanto')) {
                $table->decimal('monto_adelanto', 10, 2)->default(0)->after('porcentaje_adelanto');
            }
            if (! Schema::hasColumn('pedidos', 'saldo_pendiente')) {
                $table->decimal('saldo_pendiente', 10, 2)->default(0)->after('monto_adelanto');
            }
            if (! Schema::hasColumn('pedidos', 'adelanto_verificado')) {
                $table->boolean('adelanto_verificado')->default(true)->after('saldo_pendiente');
            }
            if (! Schema::hasColumn('pedidos', 'adelanto_verificado_en')) {
                $table->timestamp('adelanto_verificado_en')->nullable()->after('adelanto_verificado');
            }
            if (! Schema::hasColumn('pedidos', 'despacho_adelanto_habilitado')) {
                $table->boolean('despacho_adelanto_habilitado')->default(true)->after('adelanto_verificado_en');
            }
        });

        // Sincronizar monto_adelanto de pedidos históricos existentes
        DB::table('pedidos')
            ->where('tipo_pago', 'completo')
            ->where('monto_adelanto', 0)
            ->update(['monto_adelanto' => DB::raw('total'), 'saldo_pendiente' => 0]);

        // Índices de optimización de consultas SQL (Eliminación de Full Table Scans)
        $this->addIndexIfMissing('productos', 'idx_productos_hub_cat_oferta', ['aprobado_hub', 'categoria', 'en_oferta']);
        $this->addIndexIfMissing('productos', 'idx_productos_artesano_hub', ['artesano_id', 'aprobado_hub']);
        $this->addIndexIfMissing('productos', 'idx_productos_precio', ['precio']);
        $this->addIndexIfMissing('productos', 'idx_productos_puntuacion', ['puntuacion']);

        $this->addIndexIfMissing('pedidos', 'idx_pedidos_estado_fecha', ['estado_pedido', 'created_at']);
        $this->addIndexIfMissing('pedidos', 'idx_pedidos_cliente_fecha', ['cliente_id', 'created_at']);
        $this->addIndexIfMissing('pedidos', 'idx_pedidos_repartidor_estado', ['repartidor_id', 'estado_pedido']);
        $this->addIndexIfMissing('pedidos', 'idx_pedidos_adelanto_despacho', ['tipo_pago', 'despacho_adelanto_habilitado']);

        $this->addIndexIfMissing('artesanos', 'idx_artesanos_validacion', ['estado_validacion']);
        $this->addIndexIfMissing('repartidores', 'idx_repartidores_disp_estado', ['disponible', 'estado']);
    }

    protected function addIndexIfMissing(string $tableName, string $indexName, array $columns): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }
        try {
            $colsSql = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
            DB::statement("CREATE INDEX IF NOT EXISTS `{$indexName}` ON `{$tableName}` ({$colsSql})");
        } catch (\Throwable $e) {
            try {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            } catch (\Throwable $ignored) {
            }
        }
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $cols = [
                'latitud_entrega', 'longitud_entrega', 'google_maps_url',
                'tipo_pago', 'porcentaje_adelanto', 'monto_adelanto',
                'saldo_pendiente', 'adelanto_verificado', 'adelanto_verificado_en',
                'despacho_adelanto_habilitado',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('pedidos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
