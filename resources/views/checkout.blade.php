@extends('layouts.app')

@section('title', 'Finalizar Compra Segura (Purchase) | Portal del Artesano')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<style>
    .gmaps-picker-card {
        background: #F8FAFC;
        border: 1.5px solid #CBD5E1;
        border-radius: 12px;
        padding: 16px;
        margin-top: 14px;
        margin-bottom: 18px;
    }
    .gmaps-zone-btn {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 0.76rem;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .gmaps-zone-btn:hover {
        background: var(--color-earth-primary);
        border-color: var(--color-earth-primary);
        color: #fff;
    }
    .gmaps-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 12px;
    }
    @media (max-width: 768px) {
        .gmaps-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="container" style="padding-top: 30px; padding-bottom: 60px;">
    <!-- Breadcrumb -->
    <nav aria-label="Ruta de navegación" style="margin-bottom: 20px; font-size: 0.85rem; color: var(--color-charcoal-muted);">
        <ol style="display: flex; gap: 8px; list-style: none;">
            <li><a href="{{ route('home') }}" style="color: var(--color-earth-primary);">Inicio</a></li>
            <li>/</li>
            <li><a href="{{ route('carrito.index') }}" style="color: var(--color-earth-primary);">Carrito de Compras</a></li>
            <li>/</li>
            <li aria-current="page" style="color: var(--color-charcoal-dark); font-weight: 600;">Checkout & Envío Internacional</li>
        </ol>
    </nav>

    <h1 style="font-family: var(--font-serif); font-size: 2rem; color: var(--color-charcoal-dark); margin-bottom: 24px;">
        Confirmación de Compra y Certificación de Envío
    </h1>

    <div class="checkout-grid">
        <!-- Columna 1: Formulario de Despacho y Pago -->
        <section class="checkout-form-card" aria-label="Formulario de datos de envío y pago">
            <form action="{{ route('checkout.store') }}" method="POST" id="checkout-form">
                @csrf

                <!-- 1. Datos del Comprador -->
                <h2 class="form-section-title">
                    <span>1. Información del Destinatario</span>
                </h2>

                <div class="form-row-2col" style="margin-bottom: 16px;">
                    <div>
                        <label class="form-label" for="nombre_comprador">Nombres:</label>
                        <input type="text" id="nombre_comprador" class="form-control" value="{{ $user->nombre }}" readonly style="background-color: #EEE;">
                    </div>
                    <div>
                        <label class="form-label" for="apellido_comprador">Apellidos:</label>
                        <input type="text" id="apellido_comprador" class="form-control" value="{{ $user->apellido }}" readonly style="background-color: #EEE;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="correo_comprador">Correo de Notificación y Certificados:</label>
                    <input type="email" id="correo_comprador" class="form-control" value="{{ $user->correo ?? $user->email }}" readonly style="background-color: #EEE;">
                </div>

                <div class="form-group">
                    <label class="form-label" for="telefono_contacto">Teléfono de Contacto (con código de país) *:</label>
                    <input type="tel" 
                           id="telefono_contacto" 
                           name="telefono_contacto" 
                           class="form-control" 
                           placeholder="Ej. +51 984 000 000 ó +1 555 123 4567" 
                           value="{{ old('telefono_contacto', $user->telefono) }}" 
                           required>
                    <span style="font-size: 0.78rem; color: var(--color-charcoal-muted);">
                        Utilizado exclusivamente para coordinar la entrega local en Cusco.
                    </span>
                </div>

                <!-- 2. Dirección de Envío y Selección de Modalidad -->
                <h2 class="form-section-title" style="margin-top: 30px;">
                    <span>2. Modalidad de Entrega en la Región Cusco (Delivery o Recojo en Tienda)</span>
                </h2>

                <!-- Selector Principal: Delivery vs Recojo en Tienda -->
                <div class="form-group">
                    <label class="form-label">¿Cómo deseas recibir tus piezas artesanales? *:</label>
                    <div class="shipping-options-grid">
                        <label class="shipping-radio-card" id="card-mode-delivery" style="cursor: pointer;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="modalidad_entrega" id="mode_delivery" value="delivery" checked onchange="cambiarModalidadEntrega('delivery')">
                                <strong>🛵 Delivery a Domicilio</strong>
                            </div>
                            <span style="font-size: 0.8rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                Despacho a tu puerta en Cusco o Valle Sagrado.
                            </span>
                        </label>

                        <label class="shipping-radio-card" id="card-mode-recojo" style="cursor: pointer;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="modalidad_entrega" id="mode_recojo" value="recojo" onchange="cambiarModalidadEntrega('recojo')">
                                <strong>🏬 Recojo en Tienda</strong>
                            </div>
                            <span style="font-size: 0.8rem; color: var(--color-fairtrade-green); font-weight: 700; margin-top: 4px;">
                                ¡GRATIS! (S/ 0.00) • Centro Histórico
                            </span>
                        </label>
                    </div>
                </div>

                <!-- BLOQUE A: DELIVERY A DOMICILIO -->
                <div id="seccion_delivery_campos">
                    <div class="form-group">
                        <label class="form-label" for="pais_destino">Zona de Entrega en Cusco *:</label>
                        <select name="pais_destino" id="pais_destino" class="form-control" onchange="actualizarCostoSegunDestino(this.value)">
                            <option value="Cusco (Ciudad / Urbano)">Cusco Ciudad - Zona Urbana (Centro Histórico, Wanchaq, San Sebastián, San Jerónimo, Santiago)</option>
                            <option value="Cusco (Valle Sagrado y Provincias)">Cusco - Valle Sagrado y Provincias (Urubamba, Pisac, Calca, Ollantaytambo, Chinchero, etc.)</option>
                        </select>
                        <span style="font-size: 0.78rem; color: var(--color-fairtrade-green); font-weight: 600; margin-top: 4px; display: block;">
                            📍 Cobertura logística exclusiva para entregas dentro de la Región del Cusco.
                        </span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tarifa de transporte según zona *:</label>
                        <div class="shipping-options-grid">
                            <label class="shipping-radio-card" id="card-shipping-urbano">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="radio" name="tipo_envio" id="tipo_envio_urbano" value="Cusco Urbano" checked onchange="actualizarCostoEnvio(10, 'Delivery Cusco Urbano')">
                                    <strong>Cusco Urbano</strong>
                                </div>
                                <span style="font-size: 0.85rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                    Despacho local en distritos urbanos de Cusco (24 a 48 hrs).
                                </span>
                                <span style="font-weight: 700; color: var(--color-charcoal-dark); margin-top: 6px;">
                                    + S/ 10.00 PEN
                                </span>
                            </label>

                            <label class="shipping-radio-card" id="card-shipping-provincias">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="radio" name="tipo_envio" id="tipo_envio_provincias" value="Valle Sagrado y Provincias" onchange="actualizarCostoEnvio(20, 'Delivery Valle Sagrado')">
                                    <strong>Valle Sagrado y Provincias</strong>
                                </div>
                                <span style="font-size: 0.85rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                    Despacho a Urubamba, Pisac, Ollantaytambo, Calca, Chinchero y provincias.
                                </span>
                                <span style="font-weight: 700; color: var(--color-earth-primary); margin-top: 6px;">
                                    + S/ 20.00 PEN
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="direccion_envio">Dirección Completa de Entrega (Calle, N°, Distrito / Urbanización / Referencia) *:</label>
                        <textarea name="direccion_envio" 
                                  id="direccion_envio" 
                                  class="form-control" 
                                  rows="3" 
                                  placeholder="Ej. Calle Saphy 340, Centro Histórico / Av. de la Cultura 720, Wanchaq (Ref. frente a la plaza)..." 
                                  required>{{ old('direccion_envio', $user->direccion) }}</textarea>
                    </div>

                    <!-- SELECTOR DE UBICACIÓN GOOGLE MAPS PARA EL PEDIDO -->
                    <div class="gmaps-picker-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                            <div>
                                <strong style="font-size: 0.95rem; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <span>🗺️</span> Ubicación Exacta en Google Maps para el Pedido
                                </strong>
                                <span style="font-size: 0.78rem; color: #475569;">
                                    Haz clic o arrastra el marcador en el mapa para fijar tu punto exacto de entrega y previsualizarlo en Google Maps.
                                </span>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" onclick="usarMiUbicacionGps()" style="font-size: 0.78rem; padding: 6px 12px;">
                                📍 Usar mi GPS actual
                            </button>
                        </div>

                        <!-- Accesos rápidos por zonas de Cusco -->
                        <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px;">
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.51676, -71.97878, 'Plaza de Armas, Centro Histórico, Cusco')">Plaza de Armas</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.51450, -71.97400, 'Barrio de San Blas, Cusco')">San Blas</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.52200, -71.96800, 'Av. de la Cultura / Wanchaq, Cusco')">Wanchaq</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.52850, -71.94650, 'San Sebastián, Cusco')">San Sebastián</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.52450, -71.98600, 'Santiago, Cusco')">Santiago</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.30420, -72.11670, 'Urubamba, Valle Sagrado, Cusco')">Urubamba</button>
                            <button type="button" class="gmaps-zone-btn" onclick="fijarPuntoMapa(-13.42250, -71.84670, 'Pisac, Valle Sagrado, Cusco')">Pisac</button>
                        </div>

                        <div class="gmaps-grid">
                            <div>
                                <div style="font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                    1. Marca el pin interactivo (clic o arrastrar):
                                </div>
                                <div id="checkout-leaflet-map" style="height: 230px; width: 100%; border-radius: 8px; border: 1px solid #cbd5e1; z-index: 2;"></div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
                                    <span>2. Vista en vivo Google Maps:</span>
                                    <a id="checkout-gmaps-external-link" href="https://www.google.com/maps?q=-13.51676,-71.97878" target="_blank" rel="noopener" style="color: #2563eb; text-decoration: underline; font-size: 0.74rem;">
                                        Abrir Google Maps ↗
                                    </a>
                                </div>
                                <iframe id="checkout-gmaps-iframe"
                                        src="https://maps.google.com/maps?q=-13.51676,-71.97878&z=16&output=embed"
                                        style="width: 100%; height: 230px; border: 1px solid #cbd5e1; border-radius: 8px;"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;">
                            <div>
                                <label for="latitud_entrega" style="font-size: 0.74rem; font-weight: 700; color: #475569;">Latitud GPS:</label>
                                <input type="text" name="latitud_entrega" id="latitud_entrega" class="form-control" readonly style="font-family: monospace; font-size: 0.82rem; padding: 6px 10px; background: #fff;" value="{{ old('latitud_entrega', '-13.5167600') }}">
                            </div>
                            <div>
                                <label for="longitud_entrega" style="font-size: 0.74rem; font-weight: 700; color: #475569;">Longitud GPS:</label>
                                <input type="text" name="longitud_entrega" id="longitud_entrega" class="form-control" readonly style="font-family: monospace; font-size: 0.82rem; padding: 6px 10px; background: #fff;" value="{{ old('longitud_entrega', '-71.9787800') }}">
                            </div>
                        </div>
                        <input type="hidden" name="google_maps_url" id="google_maps_url" value="{{ old('google_maps_url', 'https://www.google.com/maps?q=-13.5167600,-71.9787800') }}">
                    </div>
                </div>

                <!-- BLOQUE B: RECOJO EN TIENDA / HUB CUSCO -->
                <div id="seccion_recojo_tienda" style="display: none; background: #FAF5EB; border: 1.5px solid #D6BEA2; border-radius: 12px; padding: 20px; margin-bottom: 22px;">
                    <div style="display: flex; gap: 14px; align-items: flex-start;">
                        <div style="font-size: 2.2rem; line-height: 1;">🏬</div>
                        <div style="flex: 1;">
                            <h3 style="font-size: 1.05rem; color: #2D1D0F; margin: 0 0 6px; font-weight: 700; font-family: var(--font-serif);">
                                Punto Oficial de Recojo en Tienda / HUB Cusco
                            </h3>
                            <p style="margin: 0; font-size: 0.9rem; color: #3E2916; line-height: 1.5;">
                                📍 <strong>HUB Central de Artesanos de Cusco:</strong> Calle Triunfo 392, Centro Histórico (a solo 1 cuadra de la Plaza de Armas del Cusco).
                            </p>
                            <div style="margin-top: 10px; font-size: 0.82rem; color: var(--color-charcoal-muted); line-height: 1.5;">
                                🕒 <strong>Horario de Atención:</strong> Lunes a Sábado de 9:00 AM a 7:00 PM.<br>
                                📦 <strong>Disponibilidad:</strong> Tu pedido estará empaquetado y listo para retiro en 24 horas hábiles presentando tu DNI o código de pedido.<br>
                                💰 <strong>Costo del Servicio:</strong> <span style="color: var(--color-fairtrade-green); font-weight: 700;">¡Totalmente GRATIS (S/ 0.00 PEN)!</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Opciones de Envoltura de Regalo con Dedicatoria Digital y QR -->
                <div class="form-group" style="background-color: #FFF9E6; border: 1.5px solid var(--color-gold); padding: 18px; border-radius: var(--radius-md); box-shadow: 0 4px 12px rgba(184, 134, 11, 0.08);">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="envoltura_regalo" id="checkout_envoltura" value="1" {{ $envolturaRegalo ? 'checked' : '' }} style="width: 20px; height: 20px; accent-color: var(--color-earth-primary); cursor: pointer;" onchange="toggleDedicatoriaPreview(this.checked)">
                            <label for="checkout_envoltura" style="font-weight: 700; cursor: pointer; color: var(--color-charcoal-dark); font-size: 1rem;">
                                🎁 Empaque artesanal de regalo con Dedicatoria Digital & Código QR (+ S/ 12.00 PEN)
                            </label>
                        </div>
                        <span class="badge" style="background: #F0DFC0; color: #8A4B08; font-size: 0.75rem; font-weight: 700;">
                            📱 Incluye Tarjeta QR
                        </span>
                    </div>

                    <div id="dedicatoria_fields_container" style="margin-top: 14px; {{ $envolturaRegalo ? '' : 'display: none;' }}">
                        <p style="font-size: 0.85rem; color: #7A5826; margin-bottom: 8px; line-height: 1.4;">
                            El maestro artesano preparará una tarjeta física personalizada que incluirá tu dedicatoria manuscrita y un <strong>Código QR Digital</strong>. Quien reciba el regalo podrá escanear el QR desde cualquier celular para leer tu mensaje y conocer a los artesanos creadores.
                        </p>
                        <input type="text" 
                               name="mensaje_regalo" 
                               id="mensaje_regalo_input"
                               class="form-control" 
                               placeholder="Escribe tu dedicatoria especial (ej: Con todo mi cariño desde las tierras del Cusco...)" 
                               maxlength="300"
                               value="{{ old('mensaje_regalo') }}"
                               oninput="actualizarPreviewDedicatoria(this.value)">

                        <!-- Vista Previa de la Tarjeta QR que se enviará -->
                        <div class="qr-live-preview-box" style="margin-top: 14px; background: #FFFFFF; border: 1.5px dashed #D4A359; border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; gap: 18px;">
                            <div style="background: #FDF9F0; border: 1px solid #E8DCBE; padding: 8px; border-radius: 8px; text-align: center; flex-shrink: 0;">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=PORTAL-ARTESANO-CUSCO-DEDICATORIA-DEMO" alt="Preview QR" style="width: 72px; height: 72px; display: block; border-radius: 4px;">
                                <span style="font-size: 0.65rem; font-weight: 700; color: #8C531B; display: block; margin-top: 4px;">QR DIGITAL</span>
                            </div>
                            <div style="flex: 1; font-size: 0.85rem;">
                                <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #9E743A; letter-spacing: 0.5px;">
                                    ✦ Vista Previa de Tarjeta para el Destinatario
                                </div>
                                <div id="preview_mensaje_texto" style="font-family: var(--font-serif); font-style: italic; color: #2C1E11; font-size: 0.95rem; margin-top: 4px; line-height: 1.4;">
                                    «Escribe tu mensaje arriba para previsualizarlo aquí...»
                                </div>
                                <div style="font-size: 0.75rem; color: #8A6844; margin-top: 4px;">
                                    Visible para: <strong>Tú (Cliente)</strong>, <strong>Taller Artesano</strong> y <strong>HUB Logístico</strong>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Modalidad de Pago (Pago Completo vs. Adelanto 50% para Despacho) -->
                <h2 class="form-section-title" style="margin-top: 30px;">
                    <span>3. Modalidad de Pago y Despacho por Adelanto</span>
                </h2>

                <div class="form-group">
                    <label class="form-label">Elige cómo abonar tu pedido *:</label>
                    <div class="shipping-options-grid">
                        <label class="shipping-radio-card" style="cursor: pointer;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="tipo_pago" id="tipo_pago_completo" value="completo" {{ old('tipo_pago', 'completo') === 'completo' ? 'checked' : '' }} onchange="cambiarModalidadPago('completo')">
                                <strong>💳 Pago Completo (100%)</strong>
                            </div>
                            <span style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                Abonas el total ahora. Despacho directo al confirmar el taller.
                            </span>
                        </label>

                        <label class="shipping-radio-card" style="cursor: pointer; border-color: #d97706; background: #fffbeb;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="tipo_pago" id="tipo_pago_adelanto" value="adelanto" {{ old('tipo_pago') === 'adelanto' ? 'checked' : '' }} onchange="cambiarModalidadPago('adelanto')">
                                <strong style="color: #92400e;">💰 Pago con Adelanto (50% + Saldo al Despacho)</strong>
                            </div>
                            <span style="font-size: 0.78rem; color: #78350f; margin-top: 4px;">
                                Abona 50% hoy para iniciar confección y paga el 50% restante contra entrega al repartidor tras habilitar el despacho.
                            </span>
                        </label>
                    </div>
                    <input type="hidden" name="porcentaje_adelanto" id="porcentaje_adelanto" value="{{ old('porcentaje_adelanto', 50) }}">

                    <div id="bloque-detalle-adelanto" style="display: {{ old('tipo_pago') === 'adelanto' ? 'block' : 'none' }}; margin-top: 12px; background: #FFFBEB; border: 1.5px solid #F59E0B; border-radius: 10px; padding: 14px 16px; font-size: 0.85rem;">
                        <div style="font-weight: 700; color: #92400e; margin-bottom: 6px;">
                            📦 Despacho con Adelanto del 50% Activado
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                            <span>Adelanto a abonar ahora (50%):</span>
                            <strong id="checkout-adelanto-hoy" style="color: #059669;">S/ 0.00 PEN</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Saldo pendiente contra entrega al repartidor (50%):</span>
                            <strong id="checkout-saldo-entrega" style="color: #b45309;">S/ 0.00 PEN</strong>
                        </div>
                        <div style="font-size: 0.76rem; color: #78350f; margin-top: 8px;">
                            ℹ️ Una vez que el HUB verifique tu adelanto del 50%, se habilitará el <strong>Despacho para Adelanto</strong> y un repartidor recogerá tu pieza para entregarla en tu ubicación de Google Maps.
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Medio de Pago *:</label>
                    <div class="shipping-options-grid">
                        <label class="shipping-radio-card">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="metodo_pago" value="Yape / Plin / Transferencia BCP Cusco" checked>
                                <strong>Yape / Plin / Transferencia</strong>
                            </div>
                            <span style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                Ideal para abonar tu adelanto 50% o pago completo al instante
                            </span>
                        </label>

                        <label class="shipping-radio-card">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="radio" name="metodo_pago" value="Pago en Efectivo (Contra entrega en Cusco)">
                                <strong>Pago en Efectivo</strong>
                            </div>
                            <span style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                Contra entrega al recibir tu pedido en Cusco
                            </span>
                        </label>
                    </div>
                </div>

                <!-- 5. Consentimiento Legal - Ley N.º 29733 -->
                <div style="border-top: 1px solid var(--color-cream-border); padding-top: 18px; margin-top: 24px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 0.85rem; line-height: 1.4;">
                        <input type="checkbox" name="consentimiento_datos" id="consentimiento_datos" required style="margin-top: 3px; width: 18px; height: 18px;">
                        <span>
                            <strong>Consentimiento Informado de Datos Personales:</strong> Autorizo de manera libre, previa, expresa e inequívoca el tratamiento de mis datos personales para la gestión, coordinación y entrega de este pedido en la región del Cusco, de estricta conformidad con la <strong>Ley N.º 29733 (Ley de Protección de Datos Personales del Perú)</strong> y su Reglamento.
                        </span>
                    </label>
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" class="btn btn-accent btn-block" style="padding: 16px 24px; font-size: 1.1rem;">
                        🛡️ Confirmar y Certificar Compra
                    </button>
                </div>
            </form>
        </section>

        <!-- Columna 2: Resumen del Pedido y Transparencia -->
        <aside class="cart-summary-card" aria-label="Resumen de la orden">
            <h2 class="summary-title">Resumen de la Orden</h2>

            <div style="max-height: 320px; overflow-y: auto; margin-bottom: 20px; padding-right: 6px;">
                @foreach($carrito as $item)
                    <div style="display: flex; gap: 12px; margin-bottom: 14px; border-bottom: 1px solid var(--color-cream-border); padding-bottom: 12px;">
                        <img src="{{ $item['imagen_url'] ?? '' }}" alt="{{ $item['nombre'] ?? 'Pieza' }}" style="width: 54px; height: 54px; object-fit: cover; border-radius: var(--radius-sm);">
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 0.9rem; line-height: 1.2;">
                                {{ $item['nombre'] ?? 'Pieza artesanal' }}
                            </div>
                            <div style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 2px;">
                                {{ $item['cantidad'] ?? 1 }}x S/ {{ number_format($item['precio'] ?? 0, 2) }} | {{ $item['artesano'] ?? 'Maestro Artesano' }}
                            </div>
                        </div>
                        <div style="font-weight: 700; font-size: 0.95rem;">
                            S/ {{ number_format(($item['precio'] ?? 0) * ($item['cantidad'] ?? 1), 2) }}
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="summary-row">
                <span>Subtotal ({{ $cantTotal }} piezas):</span>
                <span>S/ {{ number_format($subtotal, 2) }}</span>
            </div>

            <div class="summary-row">
                <span>Envoltura de regalo:</span>
                <span id="summary-envoltura-cost">S/ {{ $envolturaRegalo ? '12.00' : '0.00' }}</span>
            </div>

            <div class="summary-row">
                <span>Estimado envío:</span>
                <span id="summary-shipping-cost">S/ 10.00 PEN (Cusco Urbano)</span>
            </div>

            <div class="summary-row total-row">
                <span>Total Estimado:</span>
                <span id="summary-total-amount">S/ {{ number_format($subtotal + ($envolturaRegalo ? 12 : 0) + 10, 2) }} PEN</span>
            </div>

            <div id="summary-adelanto-box" style="display: {{ old('tipo_pago') === 'adelanto' ? 'block' : 'none' }}; margin-top: 10px; padding: 10px 12px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 8px; font-size: 0.82rem;">
                <div style="display: flex; justify-content: space-between; color: #059669; font-weight: 700;">
                    <span>Adelanto hoy (50%):</span>
                    <span id="summary-adelanto-hoy">S/ 0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; color: #b45309; font-weight: 700; margin-top: 4px;">
                    <span>Saldo al entregar (50%):</span>
                    <span id="summary-saldo-entrega">S/ 0.00</span>
                </div>
            </div>

            <!-- Ficha de Trazabilidad y Garantía HUB -->
            <div style="background-color: var(--color-cream-surface); border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 14px; margin-top: 20px; font-size: 0.82rem;">
                <h4 style="font-family: var(--font-serif); margin-bottom: 6px; color: var(--color-charcoal-dark);">
                    Certificación HUB Cusco Incluida
                </h4>
                <ul style="list-style: none; color: var(--color-charcoal-muted); line-height: 1.5;">
                    <li>✓ Código QR único de autenticidad en cada pieza</li>
                    <li>✓ Verificación directa en el taller artesanal</li>
                    <li>✓ Embalaje reforzado contra vibraciones y caídas</li>
                    <li>✓ Retribución justa y directa a las familias creadoras</li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
const baseSubtotal = {{ (float) $subtotal }};
let currentEnvoltura = {{ $envolturaRegalo ? 12.00 : 0.00 }};
let currentEnvio = 10.00;
let currentTipoPago = '{{ old('tipo_pago', 'completo') }}';
let checkoutMap = null;
let checkoutMarker = null;

function actualizarCoordenadasCheckout(lat, lng) {
    const latFixed = Number(lat).toFixed(7);
    const lngFixed = Number(lng).toFixed(7);
    const latInput = document.getElementById('latitud_entrega');
    const lngInput = document.getElementById('longitud_entrega');
    const urlInput = document.getElementById('google_maps_url');
    const iframe = document.getElementById('checkout-gmaps-iframe');
    const extLink = document.getElementById('checkout-gmaps-external-link');

    const gmapsUrl = `https://www.google.com/maps?q=${latFixed},${lngFixed}`;
    if (latInput) latInput.value = latFixed;
    if (lngInput) lngInput.value = lngFixed;
    if (urlInput) urlInput.value = gmapsUrl;
    if (extLink) extLink.href = gmapsUrl;
    if (iframe) iframe.src = `https://maps.google.com/maps?q=${latFixed},${lngFixed}&z=16&output=embed`;
}

function fijarPuntoMapa(lat, lng, referencia) {
    if (checkoutMap && checkoutMarker) {
        checkoutMarker.setLatLng([lat, lng]);
        checkoutMap.setView([lat, lng], 15);
    }
    actualizarCoordenadasCheckout(lat, lng);
    const dirInput = document.getElementById('direccion_envio');
    if (dirInput && referencia && (!dirInput.value.trim() || dirInput.dataset.autoSet === '1')) {
        dirInput.value = referencia;
        dirInput.dataset.autoSet = '1';
    }
}

function usarMiUbicacionGps() {
    if (!navigator.geolocation) {
        alert('Tu navegador no soporta geolocalización GPS. Haz clic directamente sobre el mapa.');
        return;
    }
    navigator.geolocation.getCurrentPosition(
        pos => {
            fijarPuntoMapa(pos.coords.latitude, pos.coords.longitude, '');
        },
        () => {
            alert('No se pudo obtener tu GPS automáticamente. Puedes marcar el punto directamente en el mapa.');
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}

function initCheckoutMapPicker() {
    const el = document.getElementById('checkout-leaflet-map');
    if (!el || typeof L === 'undefined' || checkoutMap) return;

    const initLat = parseFloat(document.getElementById('latitud_entrega')?.value || '-13.51676');
    const initLng = parseFloat(document.getElementById('longitud_entrega')?.value || '-71.97878');

    checkoutMap = L.map(el).setView([initLat, initLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap | Google Maps Sync'
    }).addTo(checkoutMap);

    checkoutMarker = L.marker([initLat, initLng], { draggable: true }).addTo(checkoutMap);
    checkoutMarker.bindPopup('📍 Punto exacto de entrega del pedido').openPopup();

    checkoutMarker.on('dragend', function () {
        const p = checkoutMarker.getLatLng();
        actualizarCoordenadasCheckout(p.lat, p.lng);
    });

    checkoutMap.on('click', function (e) {
        checkoutMarker.setLatLng(e.latlng);
        actualizarCoordenadasCheckout(e.latlng.lat, e.latlng.lng);
    });
}

function cambiarModalidadPago(tipo) {
    currentTipoPago = tipo;
    const bloque = document.getElementById('bloque-detalle-adelanto');
    const sumBox = document.getElementById('summary-adelanto-box');
    const pctInput = document.getElementById('porcentaje_adelanto');
    const esAdelanto = tipo === 'adelanto';
    if (bloque) bloque.style.display = esAdelanto ? 'block' : 'none';
    if (sumBox) sumBox.style.display = esAdelanto ? 'block' : 'none';
    if (pctInput) pctInput.value = esAdelanto ? '50' : '100';
    recalcularGranTotal();
}

function cambiarModalidadEntrega(modo) {
    const secDelivery = document.getElementById('seccion_delivery_campos');
    const secRecojo = document.getElementById('seccion_recojo_tienda');
    const dirInput = document.getElementById('direccion_envio');
    const paisSelect = document.getElementById('pais_destino');
    const form = document.getElementById('checkout-form');

    if (modo === 'recojo') {
        if (secDelivery) secDelivery.style.display = 'none';
        if (secRecojo) secRecojo.style.display = 'block';

        if (dirInput) {
            if (!dirInput.dataset.original) {
                dirInput.dataset.original = dirInput.value;
            }
            dirInput.value = 'Recojo en Tienda: HUB Central Cusco (Calle Triunfo 392, Centro Histórico)';
        }

        if (paisSelect) {
            let opt = paisSelect.querySelector('option[value="Cusco (Recojo en Tienda)"]');
            if (!opt) {
                opt = new Option('Cusco (Recojo en Tienda / HUB Central)', 'Cusco (Recojo en Tienda)');
                paisSelect.add(opt);
            }
            paisSelect.value = 'Cusco (Recojo en Tienda)';
        }

        let radRecojo = document.getElementById('tipo_envio_recojo_hidden');
        if (!radRecojo && form) {
            radRecojo = document.createElement('input');
            radRecojo.type = 'radio';
            radRecojo.name = 'tipo_envio';
            radRecojo.id = 'tipo_envio_recojo_hidden';
            radRecojo.value = 'Recojo en Tienda';
            radRecojo.style.display = 'none';
            form.appendChild(radRecojo);
        }
        if (radRecojo) {
            radRecojo.checked = true;
        }

        const radUrbano = document.getElementById('tipo_envio_urbano');
        const radProvincias = document.getElementById('tipo_envio_provincias');
        if (radUrbano) radUrbano.checked = false;
        if (radProvincias) radProvincias.checked = false;

        actualizarCostoEnvio(0, 'Recojo en Tienda');
    } else {
        if (secDelivery) secDelivery.style.display = 'block';
        if (secRecojo) secRecojo.style.display = 'none';

        if (dirInput) {
            if (dirInput.dataset.original !== undefined && !dirInput.dataset.original.includes('Recojo en Tienda')) {
                dirInput.value = dirInput.dataset.original;
            } else {
                dirInput.value = '';
            }
        }

        const radRecojo = document.getElementById('tipo_envio_recojo_hidden');
        if (radRecojo) {
            radRecojo.checked = false;
        }

        const radUrbano = document.getElementById('tipo_envio_urbano');
        const radProvincias = document.getElementById('tipo_envio_provincias');
        if (radProvincias && radProvincias.checked) {
            actualizarCostoEnvio(20, 'Delivery Valle Sagrado');
        } else {
            if (radUrbano) radUrbano.checked = true;
            actualizarCostoEnvio(10, 'Delivery Cusco Urbano');
        }

        if (paisSelect && paisSelect.value === 'Cusco (Recojo en Tienda)') {
            paisSelect.value = 'Cusco (Ciudad / Urbano)';
        }
    }
}

function actualizarCostoEnvio(costo, label) {
    currentEnvio = parseFloat(costo);
    const shippingEl = document.getElementById('summary-shipping-cost');
    if (shippingEl) {
        shippingEl.textContent = `S/ ${currentEnvio.toFixed(2)} PEN (${label})`;
    }
    recalcularGranTotal();
}

function recalcularGranTotal() {
    const total = baseSubtotal + currentEnvoltura + currentEnvio;
    const totalEl = document.getElementById('summary-total-amount');
    if (totalEl) {
        totalEl.textContent = `S/ ${total.toFixed(2)} PEN`;
    }
    const adelanto = Math.round(total * 50) / 100;
    const saldo = Math.max(0, total - adelanto);
    const elHoy = document.getElementById('checkout-adelanto-hoy');
    const elSaldo = document.getElementById('checkout-saldo-entrega');
    const sumHoy = document.getElementById('summary-adelanto-hoy');
    const sumSaldo = document.getElementById('summary-saldo-entrega');
    if (elHoy) elHoy.textContent = `S/ ${adelanto.toFixed(2)} PEN`;
    if (elSaldo) elSaldo.textContent = `S/ ${saldo.toFixed(2)} PEN`;
    if (sumHoy) sumHoy.textContent = `S/ ${adelanto.toFixed(2)}`;
    if (sumSaldo) sumSaldo.textContent = `S/ ${saldo.toFixed(2)}`;
}

function toggleDedicatoriaPreview(isChecked) {
    const container = document.getElementById('dedicatoria_fields_container');
    if (container) {
        container.style.display = isChecked ? 'block' : 'none';
    }
    currentEnvoltura = isChecked ? 12.00 : 0.00;
    const envEl = document.getElementById('summary-envoltura-cost');
    if (envEl) {
        envEl.textContent = `S/ ${currentEnvoltura.toFixed(2)}`;
    }
    recalcularGranTotal();
}

function actualizarCostoSegunDestino(val) {
    if (val.includes('Valle Sagrado') || val.includes('Provincias')) {
        const rad = document.getElementById('tipo_envio_provincias');
        if (rad) {
            rad.checked = true;
            actualizarCostoEnvio(20, 'Valle Sagrado y Provincias');
        }
    } else {
        const rad = document.getElementById('tipo_envio_urbano');
        if (rad) {
            rad.checked = true;
            actualizarCostoEnvio(10, 'Cusco Urbano');
        }
    }
}

function actualizarPreviewDedicatoria(val) {
    const preview = document.getElementById('preview_mensaje_texto');
    if (preview) {
        preview.textContent = val.trim() ? `«${val}»` : '«Escribe tu mensaje arriba para previsualizarlo aquí...»';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('mensaje_regalo_input');
    if (input && input.value) {
        actualizarPreviewDedicatoria(input.value);
    }
    initCheckoutMapPicker();
    recalcularGranTotal();
});
</script>
@endsection
