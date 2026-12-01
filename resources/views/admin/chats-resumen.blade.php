@extends('layouts.app')

@section('title', 'Supervisión de Chats y Resúmenes Ejecutivos HUB | Portal del Artesano')

@section('content')
<div class="container" style="padding-top: 30px; padding-bottom: 60px;">
    <!-- Encabezado con Botón de Retorno -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div>
            <span class="section-tag" style="margin-bottom: 4px; display: inline-block;">
                🛡️ Control de Calidad & Trazabilidad HUB
            </span>
            <h1 style="font-family: var(--font-serif); font-size: 1.85rem; color: var(--color-charcoal-dark); margin: 0;">
                Resumen Ejecutivo de Chats (Cliente ↔ Repartidor)
            </h1>
            <p style="color: var(--color-charcoal-muted); font-size: 0.95rem; margin-top: 4px;">
                Vista exclusiva para el Administrador HUB: monitorea el resumen automático de las coordinaciones de entrega entre clientes y repartidores sin intervenir en el chat directo.
            </p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">
            ← Volver al Panel HUB
        </a>
    </div>

    <!-- Tarjetas de Métricas de Mensajería -->
    <div class="dashboard-metrics-grid" style="margin-bottom: 30px;">
        <div class="metric-card">
            <span class="metric-label">Conversaciones Totales</span>
            <span class="metric-value">{{ $totalChats }}</span>
            <span class="metric-foot">Clientes y repartidores conectados</span>
        </div>
        <div class="metric-card" style="{{ $chatsAlerta > 0 ? 'border: 2px solid var(--color-danger); background: #FFF5F5;' : '' }}">
            <span class="metric-label">Requieren Asistencia HUB</span>
            <span class="metric-value" style="{{ $chatsAlerta > 0 ? 'color: var(--color-danger);' : '' }}">{{ $chatsAlerta }}</span>
            <span class="metric-foot">Alertas de demoras o incidencias</span>
        </div>
        <div class="metric-card">
            <span class="metric-label">Entregas Coordinadas</span>
            <span class="metric-value" style="color: var(--color-fairtrade-green);">{{ $chatsResueltos }}</span>
            <span class="metric-foot">Chats marcados como resueltos</span>
        </div>
    </div>

    <!-- Tabla Maestra de Resúmenes de Chats -->
    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 70px;">Chat</th>
                    <th style="width: 190px;">Cliente ↔ Repartidor</th>
                    <th style="width: 160px;">Pedido</th>
                    <th>Resumen Ejecutivo del Chat (Solo Admin HUB)</th>
                    <th style="width: 125px;">Estado & Alerta</th>
                    <th style="width: 145px;">Gestión HUB</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conversaciones as $c)
                    <tr style="{{ $c->necesita_intervencion_hub ? 'background-color: #FFF9F9;' : '' }}">
                        <td>
                            <strong>#{{ $c->id }}</strong>
                            <div style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                {{ $c->ultimo_mensaje_at ? $c->ultimo_mensaje_at->format('d/m H:i') : $c->created_at->format('d/m H:i') }}
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 0.88rem;">
                                👤 <strong>{{ $c->cliente->nombre_completo ?? 'Cliente' }}</strong>
                                <span style="font-size: 0.75rem; color: var(--color-charcoal-muted); display: block;">
                                    Destino: {{ $c->pedido->pais_destino ?? 'Cusco' }}
                                </span>
                            </div>
                            <div style="font-size: 0.85rem; margin-top: 6px; padding-top: 4px; border-top: 1px dashed #E0D5C5;">
                                🛵 <strong>{{ $c->repartidor?->nombre_completo ?? ($c->repartidor?->name ?? 'Repartidor Express') }}</strong>
                                <span style="font-size: 0.75rem; color: #1e40af; display: block;">
                                    Reparto Express Cusco
                                </span>
                            </div>
                        </td>
                        <td>
                            @if($c->pedido)
                                <div>
                                    <strong style="font-size: 0.82rem;">Pedido #{{ $c->pedido->id }}</strong>
                                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--color-earth-primary);">
                                        {{ $c->pedido->codigo_seguimiento }}
                                    </div>
                                    <div style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                        S/ {{ number_format($c->pedido->total, 2) }} PEN
                                    </div>
                                </div>
                            @else
                                <span style="font-size: 0.8rem; color: var(--color-charcoal-muted);">Entrega Express</span>
                            @endif
                        </td>
                        <td>
                            <!-- RESUMEN EJECUTIVO INTELIGENTE DEL CHAT -->
                            <div style="background: #FFFDF8; border-left: 3px solid #C88A2C; padding: 10px 14px; border-radius: 4px; font-size: 0.85rem; line-height: 1.45; color: #2C1E11;">
                                {{ $c->resumen_admin ?: 'Conversación recién iniciada entre Cliente y Repartidor. Aún no se registran mensajes de síntesis.' }}
                            </div>
                            <div style="display: flex; gap: 8px; align-items: center; margin-top: 6px; font-size: 0.75rem; color: var(--color-charcoal-muted); flex-wrap: wrap;">
                                <span>Asunto: <em>{{ $c->asunto }}</em></span>
                                <span>•</span>
                                <span>Categoría: <strong>{{ $c->categoria_consulta }}</strong></span>
                            </div>
                        </td>
                        <td>
                            <div style="margin-bottom: 6px;">
                                @if($c->estado === 'resuelto')
                                    <span class="badge badge-success">✓ Resuelto</span>
                                @elseif($c->estado === 'en_espera')
                                    <span class="badge badge-warning">⏳ En Espera</span>
                                @else
                                    <span class="badge badge-info">💬 Abierto</span>
                                @endif
                            </div>

                            @if($c->necesita_intervencion_hub)
                                <span class="badge badge-danger" style="font-size: 0.7rem; display: block; text-align: center;">
                                    ⚠️ Asistencia HUB
                                </span>
                            @else
                                <span style="font-size: 0.72rem; color: var(--color-fairtrade-green); display: block;">
                                    ✓ Coordinación OK
                                </span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.72rem; color: var(--color-charcoal-muted); font-weight: 600;">
                                    📋 Solo Resumen HUB
                                </span>

                                <!-- Formulario Rápido de Estado para el HUB -->
                                <form action="{{ route('admin.chats.estado', $c->id) }}" method="POST" style="display: flex; gap: 4px;">
                                    @csrf
                                    <select name="estado" style="font-size: 0.75rem; padding: 2px 4px; border-radius: 4px; border: 1px solid var(--color-cream-border);">
                                        <option value="abierto" {{ $c->estado === 'abierto' ? 'selected' : '' }}>Abierto</option>
                                        <option value="en_espera" {{ $c->estado === 'en_espera' ? 'selected' : '' }}>En espera</option>
                                        <option value="resuelto" {{ $c->estado === 'resuelto' ? 'selected' : '' }}>Resuelto</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline-earth btn-sm" style="font-size: 0.72rem; padding: 2px 6px;" title="Actualizar estado">
                                        ✓
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px;">
                            No hay conversaciones registradas entre clientes y repartidores en este momento.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 20px;">
        {{ $conversaciones->links() }}
    </div>
</div>
@endsection
