@extends('layouts.app')

@section('title', 'Seguimiento de Pedidos en Tiempo Real | Portal del Artesano Cusco')

@push('styles')
<style>
    .stepper-timeline {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 8px;
        margin: 28px 0;
        position: relative;
    }
    .stepper-step {
        background: #fff;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius-sm);
        padding: 12px 10px;
        text-align: center;
        transition: all 0.2s ease;
    }
    .stepper-step.completed {
        border-color: #10b981;
        background: #ecfdf5;
    }
    .stepper-step.active {
        border-color: var(--color-earth-primary);
        background: #fff8f0;
        box-shadow: 0 0 0 3px rgba(184,80,48,0.15);
    }
    .stepper-step-icon {
        font-size: 1.4rem;
        margin-bottom: 4px;
        display: block;
    }
    .stepper-step-label {
        font-size: 0.76rem;
        font-weight: 700;
        color: var(--color-charcoal-dark);
        line-height: 1.2;
    }
    .stepper-step-desc {
        font-size: 0.68rem;
        color: var(--color-charcoal-muted);
        margin-top: 3px;
    }
    #map-seguimiento {
        height: 380px;
        width: 100%;
        border-radius: var(--radius-md);
        border: 1px solid var(--color-cream-border);
        box-shadow: var(--shadow-sm);
        margin: 20px 0;
        z-index: 5;
    }
    .radar-ping {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 rgba(16,185,129,0.4);
        animation: radarPulse 1.6s infinite;
    }
    @keyframes radarPulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16,185,129,0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16,185,129,0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16,185,129,0); }
    }
</style>
@endpush

@section('content')
<div class="container" style="padding-top: 36px; padding-bottom: 70px;">

    {{-- Encabezado Principal --}}
    <div style="text-align: center; max-width: 680px; margin: 0 auto 30px;">
        <span class="badge" style="background: rgba(16,185,129,0.12); color: #059669; border: 1px solid rgba(16,185,129,0.3); font-size: 0.8rem; padding: 5px 14px; text-transform: uppercase; font-weight: 700;">
            <span class="radar-ping"></span> Radar de Trazabilidad & GPS Cusco
        </span>
        <h1 style="font-family: var(--font-serif); font-size: 2.3rem; color: var(--color-charcoal-dark); margin-top: 10px;">
            Seguimiento de Pedido en Tiempo Real
        </h1>
        <p style="color: var(--color-charcoal-muted); font-size: 0.95rem;">
            Rastrea en vivo la preparación artesanal en taller, recojo express y ruta de entrega en Cusco.
        </p>

        {{-- Buscador de Código de Seguimiento --}}
        <form action="{{ route('seguimiento.index') }}" method="GET" style="margin-top: 20px; display: flex; gap: 8px; max-width: 480px; margin-left: auto; margin-right: auto;">
            <input type="text" 
                   name="codigo" 
                   value="{{ $codigoBuscado }}" 
                   placeholder="Ingresa código (ej. REP-CUSCO-EXPRESS01)" 
                   class="form-control" 
                   style="font-family: monospace; font-size: 0.9rem; text-transform: uppercase;"
                   required>
            <button type="submit" class="btn btn-primary" style="padding: 10px 22px; font-weight: 700; white-space: nowrap;">
                🔍 Rastrear
            </button>
        </form>

        {{-- Píldoras de Acceso Rápido Demo (1-Click) --}}
        <div style="margin-top: 12px; display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; font-size: 0.8rem; color: var(--color-charcoal-muted);">
            <span>Pedidos de muestra:</span>
            @foreach($pedidosDemo as $demo)
                <a href="{{ route('seguimiento.index', ['codigo' => $demo->codigo_seguimiento]) }}" 
                   style="background: #fff; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 999px; text-decoration: none; color: var(--color-earth-primary); font-family: monospace; font-weight: 600;">
                    {{ $demo->codigo_seguimiento }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Alerta de error si no existe pedido --}}
    @if($errorMensaje)
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 16px 20px; border-radius: var(--radius-sm); margin: 0 auto 30px; max-width: 680px; text-align: center;">
            ⚠️ {{ $errorMensaje }}
        </div>
    @endif

    @if($pedido)
        @php
            $etapas = [
                'pendiente' => ['label' => 'Pedido Recibido', 'icon' => '📝', 'desc' => 'Ingresado al sistema'],
                'confirmado_artesano' => ['label' => 'Aceptado por Taller', 'icon' => '🏛️', 'desc' => 'Confirmado en Cusco'],
                'en_acopio_hub' => ['label' => 'Preparando en Taller', 'icon' => '🎨', 'desc' => 'Empaque y dedicatoria'],
                'listo_recojo' => ['label' => 'Listo para Recojo', 'icon' => '📦', 'desc' => 'PIN de recojo activo'],
                'asignado_repartidor' => ['label' => 'Repartidor Asignado', 'icon' => '🛵', 'desc' => 'Courier en ruta al taller'],
                'en_camino' => ['label' => 'En Camino al Cliente', 'icon' => '🚀', 'desc' => 'Despacho express Cusco'],
                'entregado' => ['label' => '¡Entregado!', 'icon' => '🎉', 'desc' => 'Con foto y QR'],
            ];

            $ordenEstados = ['pendiente', 'confirmado_artesano', 'en_acopio_hub', 'listo_recojo', 'asignado_repartidor', 'en_camino', 'entregado'];
            $estadoActual = $pedido->estado_pedido;
            $idxActual = array_search($estadoActual, $ordenEstados);
            if ($idxActual === false) $idxActual = 1;

            $tallerNombre = 'Taller Artesanal Don Edwin (San Blas)';
            $tallerDireccion = 'Galería Marqués N° 238, Cusco';
            if ($pedido->productos->isNotEmpty() && $pedido->productos->first()->artesano) {
                $art = $pedido->productos->first()->artesano;
                $tallerNombre = "Taller {$art->nombre} {$art->apellido}";
                $tallerDireccion = $art->direccion_arte ?: 'Barrio de San Blas, Cusco';
            }
        @endphp

        {{-- Tarjeta Principal del Estado del Pedido --}}
        <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 26px; box-shadow: var(--shadow-sm); margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px; border-bottom: 1px solid #f1f5f9; padding-bottom: 18px;">
                <div>
                    <span class="badge {{ $pedido->estado_badge }}" style="font-size: 0.8rem; padding: 4px 10px;">
                        {{ $pedido->estado_legible }}
                    </span>
                    <h2 style="font-size: 1.4rem; color: var(--color-charcoal-dark); margin: 6px 0 2px;">
                        Pedido #{{ $pedido->id }} &nbsp;·&nbsp; <span style="font-family: monospace; color: var(--color-earth-primary);">{{ $pedido->codigo_seguimiento }}</span>
                    </h2>
                    <p style="color: var(--color-charcoal-muted); font-size: 0.85rem; margin: 0;">
                        Cliente: <strong>{{ $pedido->cliente->nombre_completo }}</strong> &nbsp;|&nbsp; 
                        Destino: <strong>{{ $pedido->direccion_envio }}</strong> ({{ $pedido->pais_destino }})
                    </p>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 0.75rem; color: var(--color-charcoal-muted);">Total de la Orden:</div>
                    <div style="font-size: 1.5rem; font-weight: 700; color: #059669;">
                        S/ {{ number_format($pedido->total, 2) }}
                    </div>
                    @if($pedido->envoltura_regalo)
                        <span class="badge" style="background:#fef3c7; color:#92400e; font-size: 0.72rem;">🎁 Con Dedicatoria & QR</span>
                    @endif
                </div>
            </div>

            {{-- 1. Línea de Tiempo / Stepper de 7 Fases --}}
            <div class="stepper-timeline">
                @foreach($etapas as $clave => $info)
                    @php
                        $idxEtapa = array_search($clave, $ordenEstados);
                        $isCompleted = $idxEtapa < $idxActual;
                        $isActive = $idxEtapa === $idxActual;
                    @endphp
                    <div class="stepper-step {{ $isCompleted ? 'completed' : ($isActive ? 'active' : '') }}">
                        <span class="stepper-step-icon">{{ $info['icon'] }}</span>
                        <div class="stepper-step-label">{{ $info['label'] }}</div>
                        <div class="stepper-step-desc">{{ $info['desc'] }}</div>
                        @if($isCompleted)
                            <span style="color: #10b981; font-size: 0.75rem; font-weight: bold; display: block; margin-top: 4px;">✓ Listo</span>
                        @elseif($isActive)
                            <span style="color: var(--color-earth-primary); font-size: 0.75rem; font-weight: bold; display: block; margin-top: 4px;">● En curso</span>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- 2. Mapa Interactivo de la Ruta en Cusco --}}
            @include('partials.pedido-mapa', ['pedido' => $pedido, 'mapId' => 'map-seguimiento'])

            {{-- 3. Tarjetas de Detalle Operativo: Taller y Repartidor --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 24px;">
                {{-- Info del Taller --}}
                <div style="background: var(--color-cream-surface); border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 18px;">
                    <span style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: var(--color-earth-primary); letter-spacing: 0.5px;">
                        🏛️ Taller Artesanal Origen
                    </span>
                    <h4 style="font-size: 1.05rem; margin: 6px 0 2px; color: var(--color-charcoal-dark);">
                        {{ $tallerNombre }}
                    </h4>
                    <p style="font-size: 0.82rem; color: var(--color-charcoal-muted); margin: 0 0 8px;">
                        📍 {{ $tallerDireccion }}
                    </p>
                    @if($pedido->pin_recojo)
                        <div style="background: #fff; border: 1px dashed var(--color-earth-primary); border-radius: 4px; padding: 6px 10px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.78rem;">
                            <span>🔑 PIN de recojo seguro:</span>
                            <strong style="font-family: monospace; font-size: 0.95rem; color: var(--color-earth-primary);">{{ $pedido->pin_recojo }}</strong>
                        </div>
                    @endif
                </div>

                {{-- Info del Repartidor --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-sm); padding: 18px;">
                    <span style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #2563eb; letter-spacing: 0.5px;">
                        🛵 Repartidor Asignado (Express Cusco)
                    </span>
                    @if($pedido->repartidor)
                        <h4 style="font-size: 1.05rem; margin: 6px 0 2px; color: var(--color-charcoal-dark);">
                            {{ $pedido->repartidor->name ?? $pedido->repartidor->nombre }}
                        </h4>
                        <p style="font-size: 0.82rem; color: var(--color-charcoal-muted); margin: 0 0 8px;">
                            📞 Tel: {{ $pedido->repartidor->telefono ?: '+51 984 771 234' }}
                        </p>
                        <span class="badge" style="background: #dbeafe; color: #1e40af; font-size: 0.72rem;">
                            En ruta · Motocicleta
                        </span>
                        @auth
                            @if(Auth::id() === $pedido->cliente_id && Auth::user()->isCliente())
                                <form action="{{ route('chat.iniciar') }}" method="POST" style="margin-top: 10px;">
                                    @csrf
                                    <input type="hidden" name="repartidor_id" value="{{ $pedido->repartidor_id }}">
                                    <input type="hidden" name="pedido_id" value="{{ $pedido->id }}">
                                    <input type="hidden" name="asunto" value="Entrega Pedido #{{ $pedido->id }} ({{ $pedido->codigo_seguimiento }})">
                                    <button type="submit" class="btn btn-outline-earth btn-sm" style="font-size: 0.76rem; padding: 4px 10px;">
                                        💬 Chatear con mi Repartidor
                                    </button>
                                </form>
                            @endif
                        @endauth
                    @else
                        <h4 style="font-size: 0.95rem; margin: 6px 0 2px; color: #64748b; font-style: italic;">
                            Pendiente de asignación en radar
                        </h4>
                        <p style="font-size: 0.78rem; color: #94a3b8; margin: 0;">
                            El despacho se asignará automáticamente en cuanto el taller termine el empaque.
                        </p>
                    @endif

                    @if($pedido->prueba_entrega_url)
                        <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #e2e8f0;">
                            <span style="font-size: 0.75rem; font-weight: 700; color: #059669;">📸 Evidencia Fotográfica de Entrega:</span>
                            <div style="margin-top: 6px;">
                                <a href="{{ $pedido->prueba_entrega_url }}" target="_blank">
                                    <img src="{{ $pedido->prueba_entrega_url }}" alt="Evidencia" style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;">
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 4. Dedicatoria y QR (si aplica) --}}
            @if($pedido->envoltura_regalo)
                <div style="margin-top: 20px; background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-sm); padding: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                    <div>
                        <strong style="color: #92400e; font-size: 0.9rem;">🎁 Dedicatoria Digital Asociada:</strong>
                        <p style="font-style: italic; color: #78350f; font-size: 0.85rem; margin: 4px 0 0;">
                            "{{ $pedido->mensaje_regalo ?: 'Con todo el amor desde Cusco, un homenaje a nuestras raíces andinas.' }}"
                        </p>
                    </div>
                    <div>
                        <a href="{{ $pedido->url_dedicatoria_digital }}" target="_blank" class="btn btn-outline-earth btn-sm">
                            📱 Ver Dedicatoria Digital con QR →
                        </a>
                    </div>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
