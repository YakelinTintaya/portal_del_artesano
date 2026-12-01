<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pedido extends Model
{
    use HasFactory;

    protected $table = 'pedidos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cliente_id',
        'cant_producto',
        'direccion_envio',
        'latitud_entrega',
        'longitud_entrega',
        'google_maps_url',
        'pais_destino',
        'tipo_envio',
        'envoltura_regalo',
        'mensaje_regalo',
        'subtotal',
        'comision_curaduria_hub',
        'costo_envio',
        'total',
        'tipo_pago',
        'porcentaje_adelanto',
        'monto_adelanto',
        'saldo_pendiente',
        'adelanto_verificado',
        'adelanto_verificado_en',
        'despacho_adelanto_habilitado',
        'estado_pedido',
        'codigo_seguimiento',
        'repartidor_id',
        'pin_recojo',
        'prueba_entrega_url',
        'asignada_en',
        'recogida_en',
        'entregada_en',
        'notas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitud_entrega' => 'decimal:7',
            'longitud_entrega' => 'decimal:7',
            'subtotal' => 'decimal:2',
            'comision_curaduria_hub' => 'decimal:2',
            'costo_envio' => 'decimal:2',
            'total' => 'decimal:2',
            'porcentaje_adelanto' => 'integer',
            'monto_adelanto' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
            'adelanto_verificado' => 'boolean',
            'adelanto_verificado_en' => 'datetime',
            'despacho_adelanto_habilitado' => 'boolean',
            'envoltura_regalo' => 'boolean',
            'asignada_en' => 'datetime',
            'recogida_en' => 'datetime',
            'entregada_en' => 'datetime',
        ];
    }

    /**
     * Repartidor asignado para el recojo o entrega local.
     */
    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repartidor_id');
    }

    /**
     * Cliente que realizó el pedido (Relación N:1).
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /**
     * Productos que componen el pedido (Relación N:M "Pedido posee Productos").
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'pedido_producto')
            ->withPivot('cantidad', 'precio_unitario_historico')
            ->withTimestamps();
    }

    /**
     * Indica si el pedido es modificable por el artesano o HUB antes de cerrarse.
     */
    public function esCerrado(): bool
    {
        return in_array($this->estado_pedido, ['enviado_internacional', 'entregado', 'cancelado'], true);
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado_pedido) {
            'pendiente' => 'badge-warning',
            'confirmado_artesano' => 'badge-info',
            'asignado_repartidor' => 'badge-primary',
            'en_camino' => 'badge-accent',
            'en_acopio_hub' => 'badge-primary',
            'enviado_internacional' => 'badge-accent',
            'entregado' => 'badge-success',
            'cancelado' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    public function getEstadoLegibleAttribute(): string
    {
        return match ($this->estado_pedido) {
            'pendiente' => 'Pendiente de confirmación',
            'confirmado_artesano' => 'Listo para recojo en taller',
            'asignado_repartidor' => 'Repartidor asignado',
            'en_camino' => 'Repartidor en camino (GPS Cusco)',
            'en_acopio_hub' => 'En acopio y certificación HUB',
            'enviado_internacional' => 'Enviado internacional',
            'entregado' => 'Entregado a destino',
            'cancelado' => 'Cancelado',
            default => ucfirst(str_replace('_', ' ', $this->estado_pedido)),
        };
    }

    /**
     * URL pública de la dedicatoria digital asociada al pedido (para escaneo QR).
     */
    public function getUrlDedicatoriaDigitalAttribute(): string
    {
        return route('pedidos.dedicatoria', $this->codigo_seguimiento ?? $this->id);
    }

    /**
     * URL de la imagen del código QR que apunta a la dedicatoria digital.
     */
    public function getQrDedicatoriaUrlAttribute(): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&format=png&data='.urlencode($this->url_dedicatoria_digital);
    }

    /**
     * Indica si el pedido fue registrado bajo la modalidad de adelanto parcial (50%).
     */
    public function esAdelanto(): bool
    {
        return $this->tipo_pago === 'adelanto';
    }

    /**
     * Enlace directo a Google Maps con coordenadas exactas o dirección en Cusco.
     */
    public function getGoogleMapsLinkAttribute(): string
    {
        if (! empty($this->google_maps_url)) {
            return $this->google_maps_url;
        }
        if ($this->latitud_entrega && $this->longitud_entrega) {
            return "https://www.google.com/maps?q={$this->latitud_entrega},{$this->longitud_entrega}";
        }

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode(($this->direccion_envio ?: 'Plaza de Armas').', Cusco, Perú');
    }

    /**
     * URL de navegación paso a paso en Google Maps para el Repartidor / HUB.
     */
    public function getGoogleMapsDirectionsUrlAttribute(): string
    {
        if ($this->latitud_entrega && $this->longitud_entrega) {
            return "https://www.google.com/maps/dir/?api=1&destination={$this->latitud_entrega},{$this->longitud_entrega}";
        }

        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode(($this->direccion_envio ?: 'Plaza de Armas').', Cusco, Perú');
    }

    /**
     * URL segura para mostrar Google Maps embebido (iframe) en el detalle del pedido.
     */
    public function getGoogleMapsEmbedUrlAttribute(): string
    {
        if ($this->latitud_entrega && $this->longitud_entrega) {
            return "https://maps.google.com/maps?q={$this->latitud_entrega},{$this->longitud_entrega}&z=16&output=embed";
        }

        return 'https://maps.google.com/maps?q='.urlencode(($this->direccion_envio ?: 'Plaza de Armas, Cusco').', Cusco, Perú').'&z=15&output=embed';
    }
}
