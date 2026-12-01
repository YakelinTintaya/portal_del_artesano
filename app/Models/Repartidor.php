<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repartidor extends Model
{
    use HasFactory;

    protected $table = 'repartidores';

    protected $fillable = [
        'user_id',
        'tipo_vehiculo',
        'placa',
        'telefono_contacto',
        'disponible',
        'estado',
        'latitud',
        'longitud',
        'total_entregas',
        'ganancias_acumuladas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'disponible' => 'boolean',
            'latitud' => 'float',
            'longitud' => 'float',
            'total_entregas' => 'integer',
            'ganancias_acumuladas' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'repartidor_id', 'user_id');
    }

    public function viajeActivo(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Pedido::class, 'repartidor_id', 'user_id')
            ->whereIn('estado_pedido', ['asignado_repartidor', 'en_camino']);
    }

    public function getVehiculoLabelAttribute(): string
    {
        return match ($this->tipo_vehiculo) {
            'bicicleta' => '🚲 Bicicleta Ecológica',
            'auto' => '🚗 Automóvil / Furgoneta',
            'a_pie' => '🚶 Repartidor a Pie (Casco Histórico)',
            default => '🛵 Motocicleta',
        };
    }

    public function getEstadoBadgeAttribute(): string
    {
        return $this->estado === 'activo'
            ? '<span class="badge" style="background:#27ae60; color:#fff;">Activo</span>'
            : '<span class="badge" style="background:#e74c3c; color:#fff;">Suspendido</span>';
    }
}
