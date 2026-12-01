@once
    @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        .pedido-map-card {
            background: #fff;
            border: 1px solid var(--color-cream-border);
            border-radius: var(--radius-md);
            padding: 18px 20px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
        }
        .pedido-map-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .pedido-gps-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .pedido-gps-pill.live {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .pedido-gps-pill.done {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .pedido-gps-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            animation: pedidoGpsPulse 1.5s infinite;
        }
        @keyframes pedidoGpsPulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .pedido-map-footer {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--color-cream-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.82rem;
            color: var(--color-charcoal-muted);
        }
    </style>
    @endpush

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window.__pedidoMaps = window.__pedidoMaps || {};
        window.__pedidoMapConfigs = window.__pedidoMapConfigs || {};

        window.initPedidoMap = function(cfg) {
            if (!cfg || !cfg.mapId || typeof L === 'undefined') return null;
            var el = document.getElementById(cfg.mapId);
            if (!el) return null;

            if (window.__pedidoMaps[cfg.mapId]) {
                window.__pedidoMaps[cfg.mapId].invalidateSize();
                return window.__pedidoMaps[cfg.mapId];
            }

            var map = L.map(cfg.mapId).setView(cfg.courierCoords, 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap | Portal del Artesano Cusco'
            }).addTo(map);

            var tallerIcon = L.divIcon({
                html: '<div style="background:#b45309; color:#fff; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; font-size:15px; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid #fff;">🏛️</div>',
                className: 'custom-map-icon',
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            var clienteIcon = L.divIcon({
                html: '<div style="background:#2563eb; color:#fff; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; font-size:15px; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid #fff;">📍</div>',
                className: 'custom-map-icon',
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            var riderIcon = L.divIcon({
                html: '<div style="background:#10b981; color:#fff; border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center; font-size:18px; box-shadow:0 0 0 6px rgba(16,185,129,0.28); border:2px solid #fff;">🛵</div>',
                className: 'custom-map-icon',
                iconSize: [36, 36],
                iconAnchor: [18, 18]
            });

            L.marker(cfg.tallerCoords, { icon: tallerIcon })
                .addTo(map)
                .bindPopup('<b>🏛️ ' + cfg.tallerNombre + '</b><br>' + cfg.tallerDireccion);

            L.marker(cfg.clienteCoords, { icon: clienteIcon })
                .addTo(map)
                .bindPopup('<b>📍 Destino del Cliente</b><br>' + cfg.clienteDireccion);

            var points = [cfg.tallerCoords];
            if (cfg.showCourier) {
                L.marker(cfg.courierCoords, { icon: riderIcon })
                    .addTo(map)
                    .bindPopup('<b>🛵 ' + cfg.courierNombre + '</b><br>' + cfg.courierInfo);
                points.push(cfg.courierCoords);
            }
            points.push(cfg.clienteCoords);

            var line = L.polyline(points, {
                color: '#b85030',
                weight: 4,
                opacity: 0.8,
                dashArray: '8, 8'
            }).addTo(map);

            map.fitBounds(line.getBounds(), { padding: [36, 36], maxZoom: 15 });
            window.__pedidoMaps[cfg.mapId] = map;
            return map;
        };
    </script>
    @endpush
@endonce

@php
    $mapId = $mapId ?? ('map-pedido-' . $pedido->id);
    $compact = $compact ?? false;
    $lazy = $lazy ?? false;

    $primerArtesano = $pedido->productos->first()?->artesano;
    $tallerNombre = $primerArtesano ? ('Taller ' . $primerArtesano->nombre_completo) : 'Taller Artesanal Cusco';
    $tallerDireccion = $primerArtesano?->direccion_arte ?: 'San Blas / Centro Histórico, Cusco';

    $tallerLower = mb_strtolower($tallerDireccion);
    if (str_contains($tallerLower, 'marqués') || str_contains($tallerLower, 'marques')) {
        $tallerCoords = [-13.5182, -71.9794];
    } elseif (str_contains($tallerLower, 'chinchero')) {
        $tallerCoords = [-13.5120, -71.9770];
    } elseif (str_contains($tallerLower, 'san blas')) {
        $tallerCoords = [-13.5145, -71.9740];
    } else {
        $tallerCoords = [-13.5153, -71.9765];
    }

    if ($pedido->latitud_entrega && $pedido->longitud_entrega) {
        $clienteCoords = [(float) $pedido->latitud_entrega, (float) $pedido->longitud_entrega];
    } else {
        $destinoLower = mb_strtolower((string) $pedido->direccion_envio);
        if (str_contains($destinoLower, 'wanchaq') || str_contains($destinoLower, 'pardo')) {
            $clienteCoords = [-13.5220, -71.9680];
        } elseif (str_contains($destinoLower, 'catalina') || str_contains($destinoLower, 'centro') || str_contains($destinoLower, 'sol')) {
            $clienteCoords = [-13.5170, -71.9775];
        } elseif (str_contains($destinoLower, 'sebastián') || str_contains($destinoLower, 'sebastian')) {
            $clienteCoords = [-13.5285, -71.9465];
        } elseif (str_contains($destinoLower, 'jerónimo') || str_contains($destinoLower, 'jeronimo')) {
            $clienteCoords = [-13.5430, -71.8860];
        } elseif (str_contains($destinoLower, 'santiago')) {
            $clienteCoords = [-13.5245, -71.9860];
        } else {
            $clienteCoords = [-13.5210, -71.9690];
        }
    }

    $repartidorPerfil = $pedido->repartidor?->repartidor;
    if ($repartidorPerfil && $repartidorPerfil->latitud && $repartidorPerfil->longitud) {
        $courierCoords = [(float) $repartidorPerfil->latitud, (float) $repartidorPerfil->longitud];
    } else {
        $courierCoords = [
            round(($tallerCoords[0] + $clienteCoords[0]) / 2, 4),
            round(($tallerCoords[1] + $clienteCoords[1]) / 2, 4),
        ];
    }

    $courierNombre = $pedido->repartidor?->nombre_completo ?? ($pedido->repartidor?->name ?? 'Repartidor Express Cusco');
    $courierPlaca = $repartidorPerfil?->placa ?: 'CU-8921';
    $courierTelefono = $pedido->repartidor?->telefono ?: '+51 984 771 234';
    $showCourier = (bool) $pedido->repartidor_id || in_array($pedido->estado_pedido, ['asignado_repartidor', 'en_camino', 'entregado'], true);
    $esEntregado = $pedido->estado_pedido === 'entregado';

    $mapConfig = [
        'mapId' => $mapId,
        'tallerCoords' => $tallerCoords,
        'clienteCoords' => $clienteCoords,
        'courierCoords' => $courierCoords,
        'tallerNombre' => $tallerNombre,
        'tallerDireccion' => $tallerDireccion,
        'clienteDireccion' => (string) ($pedido->direccion_envio ?: 'Cusco'),
        'courierNombre' => $courierNombre,
        'courierInfo' => "Placa: {$courierPlaca} · Tel: {$courierTelefono}",
        'showCourier' => $showCourier,
    ];
@endphp

<div class="pedido-map-card" id="card-{{ $mapId }}">
    <div class="pedido-map-header">
        <div>
            <h3 style="font-size: 1rem; margin: 0; color: var(--color-charcoal-dark); display: flex; align-items: center; gap: 8px;">
                <span>🗺️</span> Ruta Satelital en Cusco · Pedido #{{ $pedido->id }}
            </h3>
            <div style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 2px;">
                🏛️ {{ $tallerNombre }} &nbsp;➔&nbsp; 📍 {{ $pedido->tipo_envio }}
            </div>
        </div>

        <span class="pedido-gps-pill {{ $esEntregado ? 'done' : 'live' }}">
            @if($esEntregado)
                ✓ Entregado en Destino
            @else
                <span class="pedido-gps-dot"></span> GPS En Vivo
            @endif
        </span>
    </div>

    <div style="display: grid; grid-template-columns: {{ $compact ? '1fr' : '1.2fr 1fr' }}; gap: 12px;">
        <div id="{{ $mapId }}" class="pedido-leaflet-map" style="height: {{ $compact ? '250px' : '310px' }}; width: 100%; border-radius: 10px; border: 1px solid var(--color-cream-border); z-index: 2;"></div>
        @if(!$compact)
            <div style="display: flex; flex-direction: column;">
                <div style="font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
                    <span>📍 Ubicación Exacta en Google Maps</span>
                    <span style="font-family: monospace; font-size: 0.72rem; color: #64748b;">
                        {{ number_format($clienteCoords[0], 5) }}, {{ number_format($clienteCoords[1], 5) }}
                    </span>
                </div>
                <iframe src="{{ $pedido->google_maps_embed_url }}"
                        style="width: 100%; height: 288px; border: 1px solid var(--color-cream-border); border-radius: 10px;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        @endif
    </div>

    <div class="pedido-map-footer">
        <div>
            <strong>Entrega:</strong> {{ $pedido->direccion_envio }}
            @if($pedido->repartidor)
                <span style="margin-left: 8px; color: #1e40af; font-weight: 600;">
                    · 🛵 {{ $courierNombre }} ({{ $courierPlaca }})
                </span>
            @endif
        </div>

        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ $pedido->google_maps_link }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm" style="font-size: 0.74rem; padding: 4px 10px;">
                🗺️ Ver en Google Maps ↗
            </a>
            <a href="{{ $pedido->google_maps_directions_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 4px 10px;">
                🧭 Cómo llegar
            </a>
            @auth
                @if($pedido->repartidor && Auth::id() === $pedido->cliente_id && Auth::user()->isCliente())
                    <form action="{{ route('chat.iniciar') }}" method="POST" style="display: inline;">
                        @csrf
                        <input type="hidden" name="repartidor_id" value="{{ $pedido->repartidor_id }}">
                        <input type="hidden" name="pedido_id" value="{{ $pedido->id }}">
                        <input type="hidden" name="asunto" value="Entrega Pedido #{{ $pedido->id }} ({{ $pedido->codigo_seguimiento }})">
                        <button type="submit" class="btn btn-outline-earth btn-sm" style="font-size: 0.74rem; padding: 3px 10px;">
                            💬 Chatear con Repartidor
                        </button>
                    </form>
                @endif
            @endauth

            @if(!request()->routeIs('seguimiento.index'))
                <a href="{{ route('seguimiento.index', ['codigo' => $pedido->codigo_seguimiento]) }}" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 3px 10px;">
                    Abrir en Radar Completo →
                </a>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    window.__pedidoMapConfigs = window.__pedidoMapConfigs || {};
    window.__pedidoMapConfigs[@json($mapId)] = @json($mapConfig);
    @if(!$lazy)
        document.addEventListener('DOMContentLoaded', function() {
            window.initPedidoMap(window.__pedidoMapConfigs[@json($mapId)]);
        });
    @endif
</script>
@endpush
