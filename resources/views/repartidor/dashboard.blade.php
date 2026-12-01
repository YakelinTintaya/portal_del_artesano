@extends('layouts.app')

@section('title', 'Panel de Repartidor | Portal del Artesano Cusco')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<style>
    .rider-container {
        padding-top: 30px;
        padding-bottom: 60px;
        max-width: 1140px;
        margin: 0 auto;
    }
    .rider-header-card {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: #fff;
        border-radius: var(--radius-md);
        padding: 24px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
        box-shadow: var(--shadow-sm);
    }
    .rider-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 999px;
    }
    .rider-status-online {
        background: rgba(16, 185, 129, 0.2);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, 0.4);
    }
    .rider-status-offline {
        background: rgba(239, 68, 68, 0.2);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.4);
    }
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .metric-card {
        background: #fff;
        border: 1px solid var(--color-cream-border);
        border-radius: var(--radius-md);
        padding: 18px 20px;
        box-shadow: var(--shadow-sm);
    }
    .metric-val {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--color-charcoal-dark);
        margin-top: 4px;
    }
    .radar-pulse {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 rgba(16, 185, 129, 0.4);
        animation: pulse 1.5s infinite;
    }
    @keyframes pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .trip-card {
        background: #fff;
        border: 1px solid var(--color-cream-border);
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .trip-card:hover {
        box-shadow: var(--shadow-md);
    }
    .stepper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 20px 0;
        position: relative;
    }
    .stepper::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 30px;
        right: 30px;
        height: 3px;
        background: #e2e8f0;
        z-index: 1;
        transform: translateY(-50%);
    }
    .step-item {
        position: relative;
        z-index: 2;
        background: #fff;
        padding: 0 10px;
        text-align: center;
    }
    .step-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 6px;
        font-weight: 700;
        font-size: 0.85rem;
    }
    .step-active {
        background: var(--color-terracotta);
        color: #fff;
        box-shadow: 0 0 0 4px rgba(194, 65, 12, 0.2);
    }
    .step-completed {
        background: #10b981;
        color: #fff;
    }
    .step-pending {
        background: #f1f5f9;
        color: #94a3b8;
        border: 1px solid #cbd5e1;
    }
    #map-courier {
        height: 340px;
        width: 100%;
        border-radius: var(--radius-md);
        border: 1px solid var(--color-cream-border);
        margin: 16px 0;
        z-index: 5;
    }
</style>
@endpush

@section('content')
<div class="rider-container">

    {{-- 1. Encabezado Dinámico del Panel de Reparto Cusco --}}
    @php
        $vehiculoEmoji = match ($repartidor->tipo_vehiculo) {
            'bicicleta' => '🚲',
            'auto' => '🚗',
            'a_pie' => '🚶',
            default => '🛵',
        };
        $vehiculoTexto = match ($repartidor->tipo_vehiculo) {
            'bicicleta' => 'Bicicleta',
            'auto' => 'Automóvil / Furgoneta',
            'a_pie' => 'A Pie (Casco Histórico)',
            default => 'Motocicleta',
        };
    @endphp
    <div class="rider-header-card" style="flex-direction: column; align-items: stretch; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px; flex-wrap: wrap;">
                    <span id="rider-vehiculo-emoji" style="font-size: 1.4rem;">{{ $vehiculoEmoji }}</span>
                    <h1 style="font-size: 1.5rem; margin: 0; font-family: var(--font-serif); color: #fff;">
                        Reparto Express Cusco · Panel de Reparto
                    </h1>
                    <span id="rider-status-badge" class="rider-status-badge {{ $repartidor->disponible ? 'rider-status-online' : 'rider-status-offline' }}">
                        @if($repartidor->disponible)
                            <span class="radar-pulse"></span> Disponible para Viajes
                        @else
                            🔴 Desconectado
                        @endif
                    </span>
                </div>
                <p style="margin: 0; font-size: 0.85rem; color: #94a3b8;">
                    Repartidor: <b id="rider-hdr-nombre" style="color: #f1f5f9;">{{ Auth::user()->nombre_completo ?: Auth::user()->name }}</b> &nbsp;|&nbsp;
                    Vehículo: <b id="rider-hdr-vehiculo">{{ $vehiculoTexto }}</b> (Placa: <span id="rider-hdr-placa">{{ $repartidor->placa ?: 'CU-7842' }}</span>) &nbsp;|&nbsp;
                    Teléfono: <b id="rider-hdr-telefono">{{ $repartidor->telefono_contacto ?: Auth::user()->telefono }}</b>
                </p>
            </div>

            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <form id="form-toggle-disponibilidad" action="{{ route('repartidor.disponibilidad') }}" method="POST" onsubmit="toggleDisponibilidadAjax(event)">
                    @csrf
                    <button type="submit"
                            id="btn-toggle-disponibilidad"
                            class="btn btn-sm"
                            style="{{ $repartidor->disponible ? 'background:#ef4444; border-color:#ef4444; color:#fff;' : 'background:#10b981; border-color:#10b981; color:#fff;' }}">
                        {{ $repartidor->disponible ? 'Desconectarme 🔴' : 'Ponerse en Línea 🟢' }}
                    </button>
                </form>
            </div>
        </div>

        <div id="rider-live-toast" style="display: none; font-size: 0.82rem; padding: 8px 14px; border-radius: 8px; background: rgba(16, 185, 129, 0.18); border: 1px solid rgba(16, 185, 129, 0.45); color: #a7f3d0; font-weight: 600;"></div>
    </div>

    {{-- Mensajes de Notificación Flash --}}
    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom: 20px;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info" style="margin-bottom: 20px;">
            {{ session('info') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning" style="margin-bottom: 20px;">
            {{ session('warning') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" style="margin-bottom: 20px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- 2. Tira de Métricas y Rendimiento del Repartidor --}}
    <div class="metrics-grid">
        <div class="metric-card">
            <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: var(--color-charcoal-muted); letter-spacing: 0.5px;">
                💰 Ganancias Acumuladas
            </span>
            <div class="metric-val" style="color: #059669;">
                S/ {{ number_format($repartidor->ganancias_acumuladas, 2) }} <span style="font-size: 0.85rem; font-weight: normal; color: #64748b;">PEN</span>
            </div>
            <span style="font-size: 0.72rem; color: #64748b;">Disponible para liquidación semanal</span>
        </div>

        <div class="metric-card">
            <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: var(--color-charcoal-muted); letter-spacing: 0.5px;">
                📦 Entregas Realizadas
            </span>
            <div class="metric-val">
                {{ $repartidor->total_entregas }} <span style="font-size: 0.85rem; font-weight: normal; color: #64748b;">viajes</span>
            </div>
            <span style="font-size: 0.72rem; color: #64748b;">100% de cumplimiento con foto</span>
        </div>

        <div class="metric-card">
            <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: var(--color-charcoal-muted); letter-spacing: 0.5px;">
                ⭐ Calificación del Servicio
            </span>
            <div class="metric-val" style="color: #d97706;">
                5.0 <span style="font-size: 0.9rem;">★★★★★</span>
            </div>
            <span style="font-size: 0.72rem; color: #64748b;">Nivel Oro · Taller & Cliente</span>
        </div>

        <div class="metric-card">
            <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: var(--color-charcoal-muted); letter-spacing: 0.5px;">
                📍 Cobertura Logística
            </span>
            <div class="metric-val" style="font-size: 1.25rem;">
                Cusco Centro
            </div>
            <span style="font-size: 0.72rem; color: #64748b;">San Blas · Wanchaq · San Jerónimo</span>
        </div>

        @if(Auth::user()->isRepartidor())
            <div class="metric-card" style="border-left: 4px solid var(--color-earth-primary);">
                <span style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: var(--color-charcoal-muted); letter-spacing: 0.5px;">
                    Mensajería en Vivo
                </span>
                <div class="metric-val" style="font-size: 1.5rem;">
                    💬 Chats
                </div>
                <a href="{{ route('chat.index') }}" style="font-size: 0.78rem; color: var(--color-earth-primary); font-weight: 700; text-decoration: underline;">
                    Bandeja con Clientes →
                </a>
            </div>
        @endif
    </div>

    {{-- 3. MÓDULO A: VIAJE ACTIVO EN CURSO (SI TIENE UNO ASIGNADO) --}}
    @if($viajeActivo)
        @php
            $isAssigned = in_array($viajeActivo->estado_pedido, ['asignado_repartidor', 'confirmado_artesano']);
            $isEnCamino = $viajeActivo->estado_pedido === 'en_camino';
            $tallerNombre = 'Taller Artesanal Don Edwin (San Blas)';
            $tallerDireccion = 'Galería Artesanal Marqués N° 238 / San Blas, Cusco';
            if ($viajeActivo->productos->isNotEmpty() && $viajeActivo->productos->first()->artesano) {
                $art = $viajeActivo->productos->first()->artesano;
                $tallerNombre = "Taller {$art->nombre} {$art->apellido}";
                $tallerDireccion = $art->direccion_arte ?: 'Barrio Tradicional de San Blas, Cusco';
            }
        @endphp

        <div style="background: #fff; border: 2px solid #2563eb; border-radius: var(--radius-md); padding: 24px; margin-bottom: 30px; box-shadow: var(--shadow-md);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
                <div>
                    <span style="background: #dbeafe; color: #1e40af; font-size: 0.72rem; font-weight: 700; padding: 3px 8px; border-radius: 4px; text-transform: uppercase;">
                        ⚡ Viaje Activo Asignado
                    </span>
                    <h2 style="font-size: 1.3rem; margin: 4px 0 0; color: var(--color-charcoal-dark);">
                        Pedido #{{ $viajeActivo->id }} &nbsp;·&nbsp; <span style="font-size: 0.95rem; color: #64748b; font-weight: normal;">{{ $viajeActivo->codigo_seguimiento }}</span>
                    </h2>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 0.75rem; color: #64748b; display: block;">Ganancia por este viaje:</span>
                    <b style="font-size: 1.25rem; color: #059669;">
                        S/ {{ number_format(max(10, $viajeActivo->costo_envio), 2) }} PEN
                    </b>
                </div>
            </div>

            {{-- Stepper de Fases del Viaje --}}
            <div class="stepper">
                <div class="step-item">
                    <div class="step-circle {{ $isAssigned ? 'step-active' : 'step-completed' }}">
                        {{ $isAssigned ? '1' : '✓' }}
                    </div>
                    <span style="font-size: 0.75rem; font-weight: 600;">1. Dirígete al Taller</span>
                </div>
                <div class="step-item">
                    <div class="step-circle {{ $isEnCamino ? 'step-active' : ($isAssigned ? 'step-pending' : 'step-completed') }}">
                        {{ $isEnCamino ? '2' : ($isAssigned ? '2' : '✓') }}
                    </div>
                    <span style="font-size: 0.75rem; font-weight: 600;">2. En Ruta al Cliente</span>
                </div>
                <div class="step-item">
                    <div class="step-circle step-pending">
                        3
                    </div>
                    <span style="font-size: 0.75rem; font-weight: 600;">3. Entrega con Foto</span>
                </div>
            </div>

            {{-- Mapa Interactivo Leaflet con Telemetría GPS --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                <span style="font-size: 0.82rem; font-weight: 600; color: #1e293b;">
                    🗺️ Telemetría y Navegación GPS en Cusco
                </span>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="centrarEnRepartidor()" style="font-size: 0.75rem;">
                        📍 Mi Posición
                    </button>
                    <a href="{{ $viajeActivo->google_maps_directions_url }}" 
                       target="_blank" 
                       rel="noopener" 
                       class="btn btn-primary btn-sm" 
                       style="font-size: 0.75rem;">
                        🗺️ Ruta en Google Maps ↗
                    </a>
                </div>
            </div>

            <div id="map-courier"></div>

            {{-- Ficha de Recojo y Destino --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 14px; background: #f8fafc; padding: 16px; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 4px;">
                        🏪 PUNTO DE RECOJO (TALLER ARTESANAL):
                    </span>
                    <b style="color: #1e293b; font-size: 0.92rem;">{{ $tallerNombre }}</b>
                    <p style="margin: 2px 0; font-size: 0.82rem; color: #475569;">
                        📍 {{ $tallerDireccion }}
                    </p>
                    <span style="font-size: 0.75rem; color: #0284c7;">
                        📞 Contacto Taller: +51 984 556 789
                    </span>
                </div>

                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 4px;">
                        📍 PUNTO DE ENTREGA (CLIENTE):
                    </span>
                    <b style="color: #1e293b; font-size: 0.92rem;">{{ $viajeActivo->cliente ? $viajeActivo->cliente->name : 'Cliente Registrado' }}</b>
                    <p style="margin: 2px 0; font-size: 0.82rem; color: #475569;">
                        🏠 {{ $viajeActivo->direccion_envio }}, Cusco ({{ $viajeActivo->pais_destino }})
                    </p>
                    @if($viajeActivo->cliente && $viajeActivo->cliente->telefono)
                        <span style="font-size: 0.75rem; color: #059669; display: block;">
                            📞 Tel: {{ $viajeActivo->cliente->telefono }}
                        </span>
                    @endif
                    @if($viajeActivo->instrucciones_entrega)
                        <span style="font-size: 0.75rem; color: #d97706; display: block; margin-top: 2px;">
                            ℹ️ Nota: {{ $viajeActivo->instrucciones_entrega }}
                        </span>
                    @endif
                    @if($viajeActivo->esAdelanto() && $viajeActivo->saldo_pendiente > 0)
                        <div style="margin-top: 8px; padding: 8px 10px; background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 6px; font-size: 0.8rem; color: #92400e;">
                            <strong>💰 DESPACHO POR ADELANTO ({{ $viajeActivo->porcentaje_adelanto }}%):</strong><br>
                            Adelanto ya pagado: <b>S/ {{ number_format($viajeActivo->monto_adelanto, 2) }}</b> ·
                            <strong>Cobrar saldo al entregar: S/ {{ number_format($viajeActivo->saldo_pendiente, 2) }} PEN</strong>
                        </div>
                    @endif
                    @if(Auth::user()->isRepartidor())
                        <form action="{{ route('chat.iniciar') }}" method="POST" style="margin-top: 8px;">
                            @csrf
                            <input type="hidden" name="repartidor_id" value="{{ Auth::id() }}">
                            <input type="hidden" name="cliente_id" value="{{ $viajeActivo->cliente_id }}">
                            <input type="hidden" name="pedido_id" value="{{ $viajeActivo->id }}">
                            <input type="hidden" name="asunto" value="Coordinación de entrega Pedido #{{ $viajeActivo->id }} ({{ $viajeActivo->codigo_seguimiento }})">
                            <button type="submit" class="btn btn-outline-earth btn-sm" style="font-size: 0.76rem; padding: 4px 10px;">
                                💬 Chatear con Cliente
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Formulario de Acción Según la Fase --}}
            <div style="margin-top: 20px; padding: 18px; border-radius: var(--radius-sm); background: {{ $isAssigned ? '#fffbeb' : '#f0fdf4' }}; border: 1.5px solid {{ $isAssigned ? '#fde047' : '#86efac' }};">
                @if($isAssigned)
                    {{-- FASE 1: CONFIRMAR RECOJO EN TALLER CON PIN --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                        <div>
                            <h3 style="font-size: 1rem; margin: 0 0 4px; color: #854d0e;">
                                🔐 Fase 1: Validar Recojo de la Pieza con PIN en Taller
                            </h3>
                            <p style="margin: 0; font-size: 0.8rem; color: #a16207;">
                                Solicita el PIN de 4 dígitos al artesano para verificar que tienes la pieza artesanal correcta.
                                @if(!empty($viajeActivo->pin_recojo))
                                    <span style="background: #fef08a; padding: 2px 6px; border-radius: 4px; font-weight: 700; color: #713f12; margin-left: 6px;">
                                        PIN Demo: {{ $viajeActivo->pin_recojo }}
                                    </span>
                                @endif
                            </p>
                        </div>
                        <form action="{{ route('repartidor.pedidos.recojo', $viajeActivo->id) }}" method="POST" style="display: flex; gap: 8px; align-items: center;">
                            @csrf
                            <input type="text" 
                                   name="pin" 
                                   placeholder="PIN (4 dígitos)" 
                                   value="{{ $viajeActivo->pin_recojo }}"
                                   maxlength="8" 
                                   class="form-control" 
                                   style="width: 140px; text-align: center; font-weight: 700; font-size: 1rem; letter-spacing: 2px;" 
                                   required>
                            <button type="submit" class="btn btn-primary" style="padding: 10px 18px; font-weight: 600;">
                                Confirmar Recojo 📦
                            </button>
                        </form>
                    </div>
                @elseif($isEnCamino)
                    {{-- FASE 2 Y 3: FINALIZAR ENTREGA CON FOTO EVIDENCIA --}}
                    <div>
                        <div style="margin-bottom: 12px;">
                            <h3 style="font-size: 1rem; margin: 0 0 4px; color: #166534;">
                                📸 Fase 3: Finalizar Entrega con Evidencia Fotográfica y GPS
                            </h3>
                            <p style="margin: 0; font-size: 0.8rem; color: #15803d;">
                                Toma una fotografía del paquete entregado en el domicilio del cliente para garantizar la trazabilidad y liberar tu cobro.
                            </p>
                        </div>
                        <form action="{{ route('repartidor.pedidos.entregar', $viajeActivo->id) }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 12px;">
                            @csrf
                            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 240px;">
                                    <label class="form-label" style="font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">
                                        Adjuntar Fotografía de Entrega (Cámara o Archivo):
                                    </label>
                                    <input type="file" 
                                           name="prueba_foto" 
                                           id="prueba_foto" 
                                           accept="image/*" 
                                           capture="environment"
                                           class="form-control" 
                                           style="padding: 8px;"
                                           onchange="previewPhoto(this)">
                                </div>
                                <div style="padding-top: 18px;">
                                    <button type="submit" class="btn btn-primary" style="padding: 12px 24px; font-weight: 700; background: #059669; border-color: #059669;">
                                        Completar Entrega y Cobrar ✅
                                    </button>
                                </div>
                            </div>
                            <div id="photo-preview-container" style="display: none; margin-top: 8px;">
                                <img id="photo-preview" src="#" alt="Previsualización de Foto" style="max-height: 140px; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: var(--shadow-sm);">
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- 4. MÓDULO B: RADAR DE ALERTAS DE VIAJE DISPONIBLES EN CUSCO --}}
    <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 24px; margin-bottom: 30px; box-shadow: var(--shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; border-bottom: 1px solid var(--color-cream-border); padding-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="radar-pulse"></span>
                <h2 style="font-size: 1.25rem; margin: 0; color: var(--color-charcoal-dark); font-family: var(--font-serif);">
                    Radar de Viajes Disponibles · Cusco
                </h2>
                <span style="font-size: 0.75rem; background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 12px; font-weight: 600;">
                    Radio 5 km
                </span>
            </div>
            <span style="font-size: 0.8rem; color: var(--color-charcoal-muted);">
                Actualizado en tiempo real
            </span>
        </div>

        @if($viajeActivo)
            <div style="text-align: center; padding: 24px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px dashed #cbd5e1;">
                <span style="font-size: 1.6rem;">🛵</span>
                <p style="margin: 6px 0 0; font-size: 0.88rem; color: #475569; font-weight: 600;">
                    Tienes un viaje activo en curso (Pedido #{{ $viajeActivo->id }}).
                </p>
                <p style="margin: 4px 0 0; font-size: 0.78rem; color: #64748b;">
                    Para recibir nuevas alertas de viaje en tu radar, finaliza primero la entrega actual.
                </p>
            </div>
        @elseif(!$repartidor->disponible)
            <div style="text-align: center; padding: 24px; background: #fef2f2; border-radius: var(--radius-sm); border: 1px dashed #fca5a5;">
                <span style="font-size: 1.6rem;">🔴</span>
                <p style="margin: 6px 0 0; font-size: 0.88rem; color: #991b1b; font-weight: 600;">
                    Te encuentras en estado DESCONECTADO.
                </p>
                <p style="margin: 4px 0 12px; font-size: 0.78rem; color: #7f1d1d;">
                    Presiona el botón "Ponerse en Línea" en la parte superior para recibir alertas de pedidos listos en talleres de Cusco.
                </p>
                <form action="{{ route('repartidor.disponibilidad') }}" method="POST" style="display: inline-block;">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary" style="background: #10b981; border-color: #10b981;">
                        Conectarme Ahora 🟢
                    </button>
                </form>
            </div>
        @elseif($viajesDisponibles->isEmpty())
            <div style="text-align: center; padding: 32px; background: #f8fafc; border-radius: var(--radius-sm);">
                <div class="radar-pulse" style="width: 16px; height: 16px; margin-bottom: 8px;"></div>
                <p style="margin: 6px 0 0; font-size: 0.9rem; color: #475569; font-weight: 600;">
                    Escaneando talleres artesanales en San Blas y Cusco...
                </p>
                <p style="margin: 4px 0 0; font-size: 0.78rem; color: #64748b;">
                    No hay viajes pendientes en este momento. Las alertas sonarán automáticamente cuando un artesano confirme su empaque.
                </p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 14px;">
                @foreach($viajesDisponibles as $viaje)
                    @php
                        $primerProducto = $viaje->productos->first();
                        $artesanoItem = $primerProducto ? $primerProducto->artesano : null;
                        $tallerItemNombre = $artesanoItem ? "Taller {$artesanoItem->nombre} {$artesanoItem->apellido}" : 'Taller Artesanal Don Edwin';
                        $tallerItemDir = $artesanoItem ? ($artesanoItem->direccion_arte ?: 'San Blas, Cusco') : 'Centro Histórico, Cusco';
                        $gananciaViaje = max(10.00, (float) $viaje->costo_envio);
                    @endphp
                    <div class="trip-card" style="border-left: 4px solid var(--color-terracotta);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
                            <div style="flex: 1; min-width: 260px;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span style="background: #fee2e2; color: #991b1b; font-size: 0.7rem; font-weight: 700; padding: 2px 6px; border-radius: 4px;">
                                        ⚡ Alerta Inmediata
                                    </span>
                                    <b style="font-size: 0.95rem;">Pedido #{{ $viaje->id }} · {{ $viaje->codigo_seguimiento }}</b>
                                    @if($viaje->envoltura_regalo)
                                        <span style="font-size: 0.7rem; background: #fdf2f8; color: #db2777; padding: 2px 6px; border-radius: 4px; font-weight: 600;">
                                            🎁 Regalo
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size: 0.82rem; color: #334155; line-height: 1.45; margin-top: 6px;">
                                    <b>🏪 Recojo:</b> {{ $tallerItemNombre }} ({{ $tallerItemDir }})<br>
                                    <b>📍 Destino:</b> {{ $viaje->direccion_envio }} · <i>Cliente: {{ $viaje->cliente ? $viaje->cliente->name : 'Comprador' }}</i><br>
                                    <b>📦 Artículos:</b> {{ $viaje->productos->count() }} producto(s) artesanal(es)
                                </div>
                            </div>

                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                                <div style="text-align: right;">
                                    <span style="font-size: 0.72rem; color: #64748b; display: block;">Tarifa a Ganar:</span>
                                    <b style="font-size: 1.25rem; color: #059669;">
                                        S/ {{ number_format($gananciaViaje, 2) }}
                                    </b>
                                </div>
                                <form action="{{ route('repartidor.pedidos.tomar', $viaje->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" style="padding: 9px 18px; font-weight: 700;">
                                        Aceptar Pedido 🛵
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 5. MÓDULO C: HISTORIAL DE ENTREGAS REALIZADAS --}}
    <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 24px; box-shadow: var(--shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-cream-border); padding-bottom: 12px;">
            <h2 style="font-size: 1.25rem; margin: 0; color: var(--color-charcoal-dark); font-family: var(--font-serif);">
                Historial de Entregas Realizadas
            </h2>
            <span style="font-size: 0.8rem; color: #059669; font-weight: 600;">
                ✓ Certificación con Evidencia Fotográfica
            </span>
        </div>

        @if($historialEntregas->isEmpty())
            <div style="text-align: center; padding: 24px; color: #64748b; font-size: 0.85rem;">
                Aún no has completado entregas. Cuando finalices un viaje, aparecerá registrado en este historial con su comprobante fotográfico.
            </div>
        @else
            <div class="table-responsive">
                <table class="table" style="width: 100%; font-size: 0.83rem;">
                    <thead>
                        <tr style="border-bottom: 1.5px solid #e2e8f0; text-align: left; color: #475569;">
                            <th style="padding: 10px 8px;">Pedido</th>
                            <th style="padding: 10px 8px;">Destinatario / Dirección</th>
                            <th style="padding: 10px 8px;">Fecha de Entrega</th>
                            <th style="padding: 10px 8px;">Evidencia Fotográfica</th>
                            <th style="padding: 10px 8px; text-align: right;">Ganancia Ganada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($historialEntregas as $entrega)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 10px 8px; font-weight: 600;">
                                    #{{ $entrega->id }}<br>
                                    <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">{{ $entrega->codigo_seguimiento }}</span>
                                </td>
                                <td style="padding: 10px 8px;">
                                    <b>{{ $entrega->cliente ? $entrega->cliente->name : 'Cliente Registrado' }}</b><br>
                                    <span style="color: #64748b; font-size: 0.75rem;">{{ $entrega->direccion_envio }}</span>
                                </td>
                                <td style="padding: 10px 8px; color: #475569;">
                                    {{ $entrega->entregada_en ? $entrega->entregada_en->format('d/m/Y H:i') : ($entrega->updated_at ? $entrega->updated_at->format('d/m/Y H:i') : 'Completado') }}
                                </td>
                                <td style="padding: 10px 8px;">
                                    @if($entrega->prueba_entrega_url)
                                        <a href="{{ asset($entrega->prueba_entrega_url) }}" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; gap: 4px; color: #0284c7; font-weight: 600;">
                                            📷 Ver Foto Prueba
                                        </a>
                                    @else
                                        <span style="color: #94a3b8;">Sin foto</span>
                                    @endif
                                </td>
                                <td style="padding: 10px 8px; text-align: right; font-weight: 700; color: #059669;">
                                    + S/ {{ number_format(max(10, (float)$entrega->costo_envio), 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    var map = null;
    var riderMarker = null;

    function previewPhoto(input) {
        var container = document.getElementById('photo-preview-container');
        var preview = document.getElementById('photo-preview');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                container.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    @if($viajeActivo)
    document.addEventListener('DOMContentLoaded', function() {
        // Coordenadas aproximadas en Cusco (Plaza de Armas / San Blas / Wanchaq)
        var tallerLat = -13.5153; // San Blas
        var tallerLng = -71.9765;
        var clienteLat = -13.5220; // Wanchaq / Cusco
        var clienteLng = -71.9680;
        var riderLat = {{ $repartidor->latitud ?: -13.5168 }};
        var riderLng = {{ $repartidor->longitud ?: -71.9785 }};

        map = L.map('map-courier').setView([riderLat, riderLng], 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap Cusco | Portal del Artesano'
        }).addTo(map);

        // Marcador Taller (Origen)
        var tallerIcon = L.divIcon({
            html: '<div style="background:#d97706; color:#fff; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; font-size:16px; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid #fff;">🏪</div>',
            className: 'custom-map-icon',
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });
        L.marker([tallerLat, tallerLng], { icon: tallerIcon })
            .addTo(map)
            .bindPopup('<b>Punto de Recojo:</b><br>{{ addslashes($tallerNombre) }}<br>{{ addslashes($tallerDireccion) }}');

        // Marcador Cliente (Destino)
        var clienteIcon = L.divIcon({
            html: '<div style="background:#2563eb; color:#fff; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; font-size:16px; box-shadow:0 2px 6px rgba(0,0,0,0.3); border:2px solid #fff;">📍</div>',
            className: 'custom-map-icon',
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });
        L.marker([clienteLat, clienteLng], { icon: clienteIcon })
            .addTo(map)
            .bindPopup('<b>Punto de Entrega:</b><br>{{ addslashes($viajeActivo->cliente ? $viajeActivo->cliente->name : "Cliente") }}<br>{{ addslashes($viajeActivo->direccion_envio) }}');

        // Marcador Repartidor en Vivo
        var riderIcon = L.divIcon({
            html: '<div style="background:#10b981; color:#fff; border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center; font-size:18px; box-shadow:0 0 0 6px rgba(16,185,129,0.3); border:2px solid #fff;">🛵</div>',
            className: 'custom-map-icon',
            iconSize: [36, 36],
            iconAnchor: [18, 18]
        });
        riderMarker = L.marker([riderLat, riderLng], { icon: riderIcon })
            .addTo(map)
            .bindPopup('<b>Tu Posición (Repartidor):</b><br>{{ Auth::user()->name }}');

        // Trazado de ruta estimada
        var polyline = L.polyline([
            [riderLat, riderLng],
            [tallerLat, tallerLng],
            [clienteLat, clienteLng]
        ], { color: '#2563eb', weight: 4, dashArray: '6, 8', opacity: 0.8 }).addTo(map);

        map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
    });

    function centrarEnRepartidor() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                if (map && riderMarker) {
                    riderMarker.setLatLng([lat, lng]);
                    map.setView([lat, lng], 15);
                }
                // Enviar telemetría al backend
                fetch("{{ route('repartidor.gps.actualizar') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ latitud: lat, longitud: lng })
                });
            }, function(err) {
                if (map && riderMarker) {
                    map.setView(riderMarker.getLatLng(), 15);
                }
            });
        } else if (map && riderMarker) {
            map.setView(riderMarker.getLatLng(), 15);
        }
    }
    @endif

    function mostrarToastRepartidor(texto, esAlerta = false) {
        const toast = document.getElementById('rider-live-toast');
        if (!toast) return;
        toast.textContent = texto;
        toast.style.display = 'block';
        toast.style.background = esAlerta ? 'rgba(239, 68, 68, 0.18)' : 'rgba(16, 185, 129, 0.18)';
        toast.style.borderColor = esAlerta ? 'rgba(239, 68, 68, 0.45)' : 'rgba(16, 185, 129, 0.45)';
        toast.style.color = esAlerta ? '#fecaca' : '#a7f3d0';
        clearTimeout(window._riderToastTimer);
        window._riderToastTimer = setTimeout(() => { toast.style.display = 'none'; }, 4000);
    }

    function togglePerfilRepartidor() {
        const panel = document.getElementById('rider-perfil-editor');
        if (!panel) return;
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    }

    async function toggleDisponibilidadAjax(event) {
        event.preventDefault();
        const form = event.target;
        const btn = document.getElementById('btn-toggle-disponibilidad');
        const badge = document.getElementById('rider-status-badge');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            const data = await res.json();
            if (data.status === 'success') {
                const online = Boolean(data.disponible);
                if (badge) {
                    badge.className = 'rider-status-badge ' + (online ? 'rider-status-online' : 'rider-status-offline');
                    badge.innerHTML = online
                        ? '<span class="radar-pulse"></span> Disponible para Viajes'
                        : '🔴 Desconectado';
                }
                if (btn) {
                    btn.textContent = online ? 'Desconectarme 🔴' : 'Ponerse en Línea 🟢';
                    btn.style.background = online ? '#ef4444' : '#10b981';
                    btn.style.borderColor = online ? '#ef4444' : '#10b981';
                }
                mostrarToastRepartidor(data.mensaje, !online);
                setTimeout(() => window.location.reload(), 650);
            }
        } catch (err) {
            form.submit();
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function guardarPerfilRepartidorAjax(event) {
        event.preventDefault();
        const form = event.target;
        const btn = document.getElementById('btn-guardar-perfil-rider');
        const msg = document.getElementById('rider-perfil-msg');
        if (btn) { btn.disabled = true; btn.textContent = 'Guardando...'; }
        if (msg) msg.textContent = '';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: new FormData(form)
            });
            const data = await res.json();
            if (res.ok && data.status === 'success' && data.perfil) {
                document.getElementById('rider-hdr-nombre').textContent = data.perfil.nombre_completo;
                document.getElementById('rider-hdr-vehiculo').textContent = data.perfil.vehiculo_texto;
                document.getElementById('rider-hdr-placa').textContent = data.perfil.placa;
                document.getElementById('rider-hdr-telefono').textContent = data.perfil.telefono;
                document.getElementById('rider-vehiculo-emoji').textContent = data.perfil.emoji;
                togglePerfilRepartidor();
                mostrarToastRepartidor('✓ ' + data.mensaje, false);
            } else {
                const errTxt = data.message || 'Verifica los campos ingresados.';
                if (msg) { msg.style.color = '#fca5a5'; msg.textContent = errTxt; }
            }
        } catch (err) {
            form.submit();
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = '💾 Guardar Cambios'; }
        }
    }
</script>
@endpush
@endsection
