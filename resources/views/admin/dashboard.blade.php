@extends('layouts.app')

@section('title', 'HUB Logístico Regional Cusco | Dashboard Profesional de Administración')

@push('styles')
<style>
    .admin-hero-bar {
        background: linear-gradient(135deg, #2C1E14 0%, #4A2C1A 100%);
        color: #fff;
        border-radius: var(--radius-md);
        padding: 26px 28px;
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: var(--shadow-md);
    }
    .admin-charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 26px;
    }
    .chart-card {
        background: #fff;
        border: 1px solid var(--color-cream-border);
        border-radius: var(--radius-md);
        padding: 18px 20px;
        box-shadow: var(--shadow-sm);
    }
    .chart-card h3 {
        font-family: var(--font-serif);
        font-size: 1.05rem;
        margin: 0 0 4px;
        color: var(--color-charcoal-dark);
    }
    .chart-card p {
        font-size: 0.78rem;
        color: var(--color-charcoal-muted);
        margin: 0 0 12px;
    }
    .chart-canvas-wrap {
        position: relative;
        height: 220px;
        width: 100%;
    }
    .sql-bench-card {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #f8fafc;
        border-radius: var(--radius-md);
        padding: 22px 24px;
        margin-top: 28px;
        box-shadow: var(--shadow-md);
        border-left: 5px solid #10b981;
    }
    .sql-stat-pill {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 10px;
        padding: 12px 14px;
    }
</style>
@endpush

@section('content')
<div class="container" style="padding-top: 24px; padding-bottom: 60px;">
    <!-- Encabezado Ejecutivo del Dashboard Profesional -->
    <div class="admin-hero-bar">
        <div style="max-width: 720px;">
            <span class="badge" style="background: rgba(245, 158, 11, 0.2); color: #FCD34D; border: 1px solid rgba(245,158,11,0.4); font-size: 0.78rem; padding: 5px 12px;">
                🏛️ HUB Central de Acopio, Curaduría y Telemetría · Cusco
            </span>
            <h1 style="font-family: var(--font-serif); font-size: 2rem; color: #fff; margin: 8px 0 6px;">
                Dashboard Ejecutivo — Portal del Artesano
            </h1>
            <p style="color: rgba(255,255,255,0.82); font-size: 0.9rem; margin: 0;">
                Control en tiempo real de publicaciones de artesanos, despacho con adelanto, geolocalización Google Maps y analítica comercial.
            </p>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.home_custom.index') }}" class="btn btn-sm" style="background: #EC4899; color: #fff; font-weight: 700; padding: 9px 14px;">
                🎨 Personalizar Inicio
            </a>
            <a href="{{ route('admin.chats.resumen') }}" class="btn btn-sm" style="background: #F59E0B; color: #1C1917; font-weight: 700; padding: 9px 14px;">
                📋 Resumen Chats
            </a>
        </div>
    </div>

    {{-- Notificaciones Flash --}}
    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 14px 20px; border-radius: var(--radius-sm); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-weight: 500; box-shadow: var(--shadow-sm);">
            <span style="font-size: 1.2rem;">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 14px 20px; border-radius: var(--radius-sm); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-weight: 500; box-shadow: var(--shadow-sm);">
            <span style="font-size: 1.2rem;">⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- 1. KPIs Globales del Dashboard Profesional -->
    <div class="dashboard-metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));">
        <div class="metric-card" style="border-top: 3px solid var(--color-earth-primary);">
            <span class="metric-label">Ventas Brutas Totales</span>
            <span class="metric-value">S/ {{ number_format($metricas['total_ventas'], 2) }}</span>
            <span class="metric-foot">{{ $metricas['pedidos_totales'] }} pedidos registrados</span>
        </div>
        <div class="metric-card" style="border-top: 3px solid #f59e0b;">
            <span class="metric-label">Despacho con Adelanto</span>
            <span class="metric-value" style="color: #b45309;">{{ $metricas['adelantos_por_despachar'] }} <small style="font-size: 0.8rem; font-weight: 600;">por habilitar</small></span>
            <span class="metric-foot">Adelantos: S/ {{ number_format($metricas['monto_adelantos_cobrados'], 2) }} · Saldo: S/ {{ number_format($metricas['saldo_pendiente_total'], 2) }}</span>
        </div>
        <div class="metric-card" style="border-top: 3px solid var(--color-fairtrade-green);">
            <span class="metric-label">Retribución Artesanos (84%)</span>
            <span class="metric-value" style="color: var(--color-fairtrade-green);">S/ {{ number_format($metricas['pagos_artesanos'], 2) }}</span>
            <span class="metric-foot">HUB (6%): S/ {{ number_format($metricas['comisiones_hub'], 2) }}</span>
        </div>
        <div class="metric-card" style="border-top: 3px solid #7c3aed;">
            <span class="metric-label">Obras de Artesanos</span>
            <span class="metric-value">{{ $metricas['productos_totales'] }}</span>
            <span class="metric-foot">
                <strong style="color: #059669;">{{ $metricas['productos_publicados'] }} aprobadas</strong> ·
                <strong style="color: #dc2626;">{{ $metricas['productos_por_revisar'] }} pendientes</strong>
            </span>
        </div>
        <div class="metric-card" style="border-top: 3px solid #2563eb;">
            <span class="metric-label">Flota de Repartidores</span>
            <span class="metric-value">{{ $metricas['repartidores_total'] }}</span>
            <span class="metric-foot"><span style="color: #10b981; font-weight: 700;">● {{ $metricas['repartidores_activos'] }}</span> en línea disponibles</span>
        </div>
        <div class="metric-card" style="border-top: 3px solid #0f766e;">
            <span class="metric-label">Talleres Acreditados</span>
            <span class="metric-value">{{ $metricas['artesanos_validados'] }}</span>
            <span class="metric-foot">{{ $metricas['artesanos_pendientes'] }} pendientes de validación</span>
        </div>
    </div>

    <!-- 2. Gráficos Analíticos Profesionales (Chart.js) -->
    <div class="admin-charts-grid">
        <div class="chart-card">
            <h3>📈 Evolución de Ventas (S/ PEN)</h3>
            <p>Ingresos diarios registrados en pedidos confirmados</p>
            <div class="chart-canvas-wrap">
                <canvas id="chartVentas"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3>🍩 Obras Artesanales por Categoría</h3>
            <p>Distribución estricta por categoría cultural de Cusco</p>
            <div class="chart-canvas-wrap">
                <canvas id="chartCategorias"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3>📦 Estado Logístico de Pedidos</h3>
            <p>Seguimiento de acopio, despacho y entregas completadas</p>
            <div class="chart-canvas-wrap">
                <canvas id="chartEstados"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. SECCIÓN PRINCIPAL: TODO LO QUE PUBLICAN LOS ARTESANOS VISIBLE PARA EL ADMIN -->
    <section id="seccion-publicaciones-artesanos" style="margin-top: 36px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
            <div>
                <h2 style="font-family: var(--font-serif); font-size: 1.45rem; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <span>🎨</span> Publicaciones de los Artesanos — Revisión y Curaduría del Admin
                </h2>
                <p style="color: var(--color-charcoal-muted); font-size: 0.86rem; margin: 4px 0 0;">
                    Cada pieza que publica un artesano aparece inmediatamente aquí para supervisión, aprobación o retiro de vitrina por el Administrador.
                </p>
            </div>

            <!-- Filtros rápidos de publicaciones -->
            <form method="GET" action="{{ route('admin.dashboard') }}#seccion-publicaciones-artesanos" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <select name="pub_estado" class="form-control" style="width: auto; font-size: 0.82rem; padding: 6px 10px;" onchange="this.form.submit()">
                    <option value="todos" {{ ($filtroPubEstado ?? 'todos') === 'todos' ? 'selected' : '' }}>Todos los estados ({{ $metricas['productos_totales'] }})</option>
                    <option value="pendientes" {{ ($filtroPubEstado ?? '') === 'pendientes' ? 'selected' : '' }}>⏳ Pendientes de revisión ({{ $metricas['productos_por_revisar'] }})</option>
                    <option value="aprobados" {{ ($filtroPubEstado ?? '') === 'aprobados' ? 'selected' : '' }}>✓ Publicados en vitrina ({{ $metricas['productos_publicados'] }})</option>
                </select>
                <select name="pub_categoria" class="form-control" style="width: auto; font-size: 0.82rem; padding: 6px 10px;" onchange="this.form.submit()">
                    <option value="todas">Todas las categorías</option>
                    @foreach(['Textiles', 'Platería', 'Cerámica', 'Imaginería', 'Decoración'] as $catOpt)
                        <option value="{{ $catOpt }}" {{ ($filtroPubCat ?? 'todas') === $catOpt ? 'selected' : '' }}>{{ $catOpt }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="data-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Obra Publicada</th>
                        <th>Artesano / Taller</th>
                        <th>Categoría</th>
                        <th>Precio / Stock</th>
                        <th>Fecha</th>
                        <th>Estado HUB</th>
                        <th>Acciones del Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($todasPublicacionesArtesanos as $pub)
                        <tr style="{{ !$pub->aprobado_hub ? 'background: #FFFBEB;' : '' }}">
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="{{ $pub->imagen_url }}" alt="{{ $pub->nombre_prod }}" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                    <div>
                                        <a href="{{ route('catalogo.show', $pub->id) }}" target="_blank" style="font-weight: 700; color: var(--color-charcoal-dark); text-decoration: underline;">
                                            {{ $pub->nombre_prod }}
                                        </a>
                                        <div style="font-size: 0.74rem; color: var(--color-charcoal-muted);">
                                            {{ Str::limit($pub->materiales_origen, 48) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong>{{ $pub->artesano?->nombre_completo ?? 'Taller Artesanal' }}</strong>
                                <div style="font-size: 0.74rem; color: var(--color-charcoal-muted);">
                                    📍 {{ $pub->artesano?->direccion_arte ?? 'Cusco' }}
                                </div>
                                @if($pub->artesano && !$pub->artesano->estado_validacion)
                                    <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.68rem; padding: 2px 6px; margin-top: 2px;">Taller sin validar</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-secondary" style="font-size: 0.76rem;">{{ $pub->categoria }}</span>
                            </td>
                            <td>
                                <strong style="color: #059669;">S/ {{ number_format($pub->precio, 2) }}</strong>
                                @if($pub->en_oferta)
                                    <span class="badge" style="background: #fee2e2; color: #b91c1c; font-size: 0.68rem; padding: 1px 5px;">🔥 Oferta</span>
                                @endif
                                <div style="font-size: 0.74rem; color: var(--color-charcoal-muted);">Stock: {{ $pub->stock }} unids.</div>
                            </td>
                            <td style="font-size: 0.78rem; color: var(--color-charcoal-muted);">
                                {{ $pub->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                @if($pub->aprobado_hub)
                                    <span class="badge badge-success" style="font-size: 0.74rem;">✓ En Vitrina</span>
                                @else
                                    <span class="badge badge-warning" style="font-size: 0.74rem;">⏳ Pendiente</span>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="{{ route('catalogo.show', $pub->id) }}" target="_blank" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 4px 8px;">
                                        👁️ Ver
                                    </a>
                                    @if(!$pub->aprobado_hub)
                                        <form action="{{ route('admin.productos.aprobar_completo', $pub->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm" style="background: #10b981; color: #fff; border: none; font-size: 0.74rem; padding: 4px 10px; font-weight: 700;">
                                                ✓ Aprobar
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.productos.toggle', $pub->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm" style="background: #f59e0b; color: #fff; border: none; font-size: 0.74rem; padding: 4px 10px;">
                                                Retirar
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.productos.destroy', $pub->id) }}"
                                          method="POST"
                                          style="display: inline;"
                                          onsubmit="return confirm('¿Seguro que deseas eliminar definitivamente la obra «{{ addslashes($pub->nombre_prod) }}»?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" title="Borrar obra" style="background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.74rem; padding: 4px 8px;">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 26px; color: var(--color-charcoal-muted);">
                                No hay publicaciones de artesanos con el filtro seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- 4. Sección: Monitoreo de Pedidos, Google Maps y Despacho para Adelanto -->
    <section style="margin-top: 38px;">
        <h2 style="font-family: var(--font-serif); font-size: 1.4rem; margin-bottom: 14px;">
            📦 Monitoreo de Pedidos, Ubicación Google Maps y Despacho por Adelanto
        </h2>

        <div class="data-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>N° Pedido</th>
                        <th>Cliente / Google Maps</th>
                        <th>Total y Modalidad de Pago</th>
                        <th>Estado / Despacho Adelanto</th>
                        <th>Actualizar Estado</th>
                        <th>Ver</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pedidosRecientes as $ped)
                        <tr>
                            <td>
                                <strong>#{{ $ped->id }}</strong>
                                <div style="font-size: 0.72rem; font-family: monospace; color: var(--color-charcoal-muted);">
                                    {{ $ped->codigo_seguimiento }}
                                </div>
                                <div style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                    {{ $ped->created_at->format('d/m/Y H:i') }}
                                </div>
                            </td>
                            <td>
                                <strong>{{ $ped->cliente?->nombre_completo ?? ($ped->cliente?->name ?? 'Cliente Comprador') }}</strong>
                                <div style="font-size: 0.78rem; color: var(--color-charcoal-muted);">
                                    {{ Str::limit($ped->direccion_envio, 55) }} ({{ $ped->tipo_envio }})
                                </div>
                                <div style="margin-top: 4px; display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="{{ $ped->google_maps_link }}" target="_blank" rel="noopener" style="font-size: 0.74rem; color: #2563eb; font-weight: 700; text-decoration: underline;">
                                        🗺️ Ubicación Google Maps ↗
                                    </a>
                                    @if($ped->envoltura_regalo)
                                        <a href="{{ $ped->url_dedicatoria_digital }}" target="_blank" style="font-size: 0.74rem; color: #8C531B; font-weight: 700; text-decoration: underline;">
                                            🎁 QR Dedicatoria
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <strong>S/ {{ number_format($ped->total, 2) }}</strong>
                                @if($ped->esAdelanto())
                                    <div style="margin-top: 4px; padding: 4px 7px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 6px; font-size: 0.72rem;">
                                        <strong style="color: #92400e;">💰 Adelanto {{ $ped->porcentaje_adelanto }}%:</strong>
                                        <span style="color: #059669;">S/ {{ number_format($ped->monto_adelanto, 2) }}</span><br>
                                        <span style="color: #b45309;">Saldo entrega: <b>S/ {{ number_format($ped->saldo_pendiente, 2) }}</b></span>
                                    </div>
                                @else
                                    <div style="font-size: 0.73rem; color: var(--color-fairtrade-green); margin-top: 2px;">
                                        ✓ Pago Completo (100%)
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $ped->estado_badge }}">{{ $ped->estado_legible }}</span>
                                @if($ped->esAdelanto() && !$ped->esCerrado())
                                    <div style="margin-top: 6px;">
                                        @if(!$ped->despacho_adelanto_habilitado)
                                            <form action="{{ route('admin.pedidos.despacho_adelanto', $ped->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm" style="background: #d97706; color: #fff; border: none; font-size: 0.72rem; padding: 5px 9px; font-weight: 700;">
                                                    ✅ Habilitar Despacho Adelanto 🛵
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge badge-success" style="font-size: 0.68rem;">✓ Despacho por Adelanto Activo</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if(!$ped->esCerrado())
                                    <form action="{{ route('admin.pedidos.estado', $ped->id) }}" method="POST" style="display: flex; gap: 6px; align-items: center;">
                                        @csrf
                                        <select name="estado_pedido" class="form-control" style="font-size: 0.78rem; padding: 4px 6px; width: auto;">
                                            <option value="pendiente" {{ $ped->estado_pedido === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                            <option value="confirmado_artesano" {{ $ped->estado_pedido === 'confirmado_artesano' ? 'selected' : '' }}>En taller artesano</option>
                                            <option value="en_acopio_hub" {{ $ped->estado_pedido === 'en_acopio_hub' ? 'selected' : '' }}>En acopio HUB</option>
                                            <option value="asignado_repartidor" {{ $ped->estado_pedido === 'asignado_repartidor' ? 'selected' : '' }}>Repartidor asignado</option>
                                            <option value="en_camino" {{ $ped->estado_pedido === 'en_camino' ? 'selected' : '' }}>En camino</option>
                                            <option value="entregado" {{ $ped->estado_pedido === 'entregado' ? 'selected' : '' }}>Entregado</option>
                                            <option value="cancelado" {{ $ped->estado_pedido === 'cancelado' ? 'selected' : '' }}>Cancelar</option>
                                        </select>
                                        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;">
                                            Guardar
                                        </button>
                                    </form>
                                @else
                                    <span style="font-size: 0.78rem; color: var(--color-charcoal-muted); font-style: italic;">Cerrado</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('pedidos.show', $ped->id) }}" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 4px 8px;">
                                    🗺️ Detalle
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- 5. Flota de Repartidores y Validación de Talleres -->
    <div class="dashboard-split-grid" style="grid-template-columns: 1fr 1fr; margin-top: 34px; gap: 24px;">
        <div>
            <h2 style="font-family: var(--font-serif); font-size: 1.25rem; margin-bottom: 12px;">
                🏛️ Talleres Pendientes de Validación ({{ $artesanosPendientesList->count() }})
            </h2>
            <div class="cart-items-card" style="padding: 16px;">
                @forelse($artesanosPendientesList as $art)
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-cream-border); padding: 12px 0; gap: 12px;">
                        <div>
                            <strong>{{ $art->nombre_completo ?: ($art->user?->name ?? 'Taller Artesanal') }}</strong>
                            <div style="font-size: 0.78rem; color: var(--color-charcoal-muted);">📍 {{ $art->direccion_arte ?: 'Cusco' }} · 📞 {{ $art->telefono ?: 'N/A' }}</div>
                        </div>
                        <form action="{{ route('admin.artesanos.toggle', $art->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-sm" style="background: #10b981; color: #fff; border: none; font-weight: 600;">
                                ✓ Validar Taller
                            </button>
                        </form>
                    </div>
                @empty
                    <div style="text-align: center; padding: 20px; color: var(--color-charcoal-muted); font-size: 0.85rem;">
                        ✨ Todos los talleres están acreditados.
                    </div>
                @endforelse
            </div>
        </div>

        <div>
            <h2 style="font-family: var(--font-serif); font-size: 1.25rem; margin-bottom: 12px;">
                🛵 Flota de Repartidores Cusco ({{ $repartidoresList->count() }})
            </h2>
            <div class="cart-items-card" style="padding: 16px;">
                @forelse($repartidoresList as $rep)
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-cream-border); padding: 10px 0; gap: 10px;">
                        <div>
                            <strong>{{ $rep->user?->name ?? 'Repartidor' }}</strong>
                            <span style="font-size: 0.72rem; font-weight: 700; color: {{ $rep->disponible ? '#059669' : '#dc2626' }}; margin-left: 6px;">
                                {{ $rep->disponible ? '🟢 En Línea' : '🔴 Ocupado' }}
                            </span>
                            <div style="font-size: 0.76rem; color: var(--color-charcoal-muted);">
                                {{ $rep->vehiculo_label }} ({{ $rep->placa ?: 'CU-REG' }}) · {{ $rep->total_entregas }} entregas · S/ {{ number_format($rep->ganancias_acumuladas, 2) }}
                            </div>
                        </div>
                        @if($rep->viajeActivo)
                            <a href="{{ route('pedidos.show', $rep->viajeActivo->id) }}" class="badge badge-warning" style="text-decoration: none;">
                                📦 Pedido #{{ $rep->viajeActivo->id }}
                            </a>
                        @endif
                    </div>
                @empty
                    <div style="text-align: center; padding: 20px; color: var(--color-charcoal-muted); font-size: 0.85rem;">
                        No hay repartidores registrados aún.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartData = @json($chartData);

    if (typeof Chart !== 'undefined') {
        const ctxVentas = document.getElementById('chartVentas');
        if (ctxVentas) {
            new Chart(ctxVentas, {
                type: 'line',
                data: {
                    labels: chartData.ventas_fechas.length ? chartData.ventas_fechas : ['Hoy'],
                    datasets: [{
                        label: 'Ventas (S/ PEN)',
                        data: chartData.ventas_montos.length ? chartData.ventas_montos : [0],
                        borderColor: '#B85030',
                        backgroundColor: 'rgba(184, 80, 48, 0.14)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const ctxCat = document.getElementById('chartCategorias');
        if (ctxCat) {
            new Chart(ctxCat, {
                type: 'doughnut',
                data: {
                    labels: chartData.categorias_labels.length ? chartData.categorias_labels : ['Textiles', 'Platería', 'Cerámica', 'Imaginería'],
                    datasets: [{
                        data: chartData.categorias_totales.length ? chartData.categorias_totales : [1, 1, 1, 1],
                        backgroundColor: ['#B85030', '#D97706', '#2E6F40', '#2563EB', '#7C3AED'],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
                }
            });
        }

        const ctxEst = document.getElementById('chartEstados');
        if (ctxEst) {
            new Chart(ctxEst, {
                type: 'bar',
                data: {
                    labels: chartData.estados_labels.length ? chartData.estados_labels : ['Pendiente'],
                    datasets: [{
                        label: 'Pedidos',
                        data: chartData.estados_totales.length ? chartData.estados_totales : [0],
                        backgroundColor: ['#F59E0B', '#3B82F6', '#8B5CF6', '#10B981', '#059669', '#EF4444'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    }
});
</script>
@endpush
