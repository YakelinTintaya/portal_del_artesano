@extends('layouts.app')

@section('title', 'Personaliza tu Regalo Andino | Portal del Artesano Cusco')

@section('content')
<div class="container" style="padding-top: 36px; padding-bottom: 70px;">

    {{-- Encabezado Principal --}}
    <div style="text-align: center; max-width: 720px; margin: 0 auto 36px;">
        <span class="badge badge-accent" style="font-size: 0.8rem; padding: 6px 14px; text-transform: uppercase; letter-spacing: 0.8px;">
            Estudio de Dedicatorias & Regalos · Cusco
        </span>
        <h1 style="font-family: var(--font-serif); font-size: 2.3rem; color: var(--color-charcoal-dark); margin-top: 10px; line-height: 1.2;">
            Personaliza tu Regalo Andino a Distancia
        </h1>
        <p style="color: var(--color-charcoal-muted); font-size: 0.98rem; margin-top: 8px;">
            Elige una pieza de arte tradicional cusqueño, redacta una dedicatoria emotiva, selecciona un motivo andino y genera una tarjeta con <strong>código QR digital interactivo</strong>.
        </p>
    </div>

    <form action="{{ route('personalizar.agregar') }}" method="POST" id="form-personalizar">
        @csrf

        <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 32px; align-items: start;">
            
            {{-- Columna Izquierda: Configuración del Regalo --}}
            <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 28px; box-shadow: var(--shadow-sm);">
                
                {{-- 1. Selección de Pieza Artesanal Base --}}
                <div style="margin-bottom: 26px;">
                    <label class="form-label" style="font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-charcoal-dark); display: flex; justify-content: space-between; align-items: center;">
                        <span>1. Selecciona la Pieza Artesanal</span>
                        <span style="font-size: 0.78rem; font-weight: normal; color: var(--color-charcoal-muted);">Stock verificado en taller</span>
                    </label>

                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; max-height: 280px; overflow-y: auto; padding: 4px; border: 1px solid #f1f5f9; border-radius: var(--radius-sm);">
                        @foreach($productosDisponibles as $p)
                            <label style="display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: var(--radius-sm); border: 2px solid {{ ($productoBase && $productoBase->id === $p->id) ? 'var(--color-earth-primary)' : '#e2e8f0' }}; background: {{ ($productoBase && $productoBase->id === $p->id) ? '#fff8f0' : '#fff' }}; cursor: pointer; transition: all 0.2s;" class="producto-card-opt" data-id="{{ $p->id }}" data-nombre="{{ $p->nombre_prod }}" data-precio="{{ number_format($p->precio_efectivo, 2) }}" data-img="{{ $p->imagen_url }}" data-taller="{{ $p->artesano?->nombre_completo ?? 'Taller Cusco' }}">
                                <input type="radio" name="producto_id" value="{{ $p->id }}" {{ ($productoBase && $productoBase->id === $p->id) ? 'checked' : '' }} style="display: none;">
                                <img src="{{ $p->imagen_url }}" alt="{{ $p->nombre_prod }}" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; shrink-0;">
                                <div style="overflow: hidden;">
                                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-charcoal-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $p->nombre_prod }}</div>
                                    <div style="font-size: 0.75rem; color: #059669; font-weight: 700;">S/ {{ number_format($p->precio_efectivo, 2) }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- 2. Elección del Estilo de Tarjeta Andina --}}
                <div style="margin-bottom: 26px;">
                    <label class="form-label" style="font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-charcoal-dark);">
                        2. Elige el Motivo Cultural de la Dedicatoria
                    </label>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        @foreach($estilosTarjeta as $idx => $estilo)
                            <label style="border: 2px solid {{ $idx === 0 ? $estilo['borde'] : '#e2e8f0' }}; background: {{ $idx === 0 ? $estilo['color'] : '#fff' }}; padding: 12px; border-radius: var(--radius-sm); cursor: pointer; display: flex; gap: 10px; align-items: flex-start; transition: all 0.2s;" class="estilo-tarjeta-opt" data-nombre="{{ $estilo['nombre'] }}" data-color="{{ $estilo['color'] }}" data-borde="{{ $estilo['borde'] }}" data-icon="{{ $estilo['icono'] }}">
                                <input type="radio" name="estilo_tarjeta" value="{{ $estilo['id'] }}" {{ $idx === 0 ? 'checked' : '' }} style="margin-top: 4px;">
                                <div>
                                    <div style="font-size: 0.85rem; font-weight: 700; color: {{ $estilo['texto_color'] }}; display: flex; align-items: center; gap: 6px;">
                                        <span>{{ $estilo['icono'] }}</span> {{ $estilo['nombre'] }}
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                        {{ $estilo['subtitulo'] }}
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Nombres y Mensaje de Dedicatoria --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div>
                        <label for="destinatario" class="form-label">¿Para quién es el detalle? *</label>
                        <input type="text" name="destinatario" id="destinatario" class="form-control" placeholder="Ej. Camila Valdivia" value="{{ old('destinatario', 'Destinatario Especial') }}" required>
                    </div>
                    <div>
                        <label for="remitente" class="form-label">¿De parte de quién? *</label>
                        <input type="text" name="remitente" id="remitente" class="form-control" placeholder="Ej. Carlos desde Lima" value="{{ old('remitente', Auth::user()?->nombre ?? 'Alguien que te quiere') }}" required>
                    </div>
                </div>

                <div style="margin-bottom: 24px;">
                    <label for="mensaje_dedicatoria" class="form-label">Mensaje o Palabras de Dedicatoria *</label>
                    <textarea name="mensaje_dedicatoria" id="mensaje_dedicatoria" rows="3" class="form-control" placeholder="Escribe tu dedicatoria especial aquí..." required style="resize: vertical;">Que esta pieza milenaria de los Andes te acompañe siempre, recordándote lo importante que eres para mí y la calidez de nuestras raíces cusqueñas.</textarea>
                    <span style="font-size: 0.75rem; color: var(--color-charcoal-muted);">
                        Esta dedicatoria se imprimirá en pergamino y se vinculará a la página web del QR.
                    </span>
                </div>

                {{-- 4. Opciones de Empaque Especial --}}
                <div style="background: var(--color-cream-surface); border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 16px; margin-bottom: 26px;">
                    <label style="display: flex; gap: 10px; align-items: center; cursor: pointer; font-size: 0.88rem; font-weight: 600; color: var(--color-charcoal-dark);">
                        <input type="checkbox" name="envoltura_regalo" id="envoltura_regalo" value="1" checked style="width: 18px; height: 18px; accent-color: var(--color-earth-primary);">
                        <span>🎁 Incluir Envoltura Ecológica con Cinta Andina y QR (+ S/ 12.00)</span>
                    </label>
                    <p style="font-size: 0.75rem; color: var(--color-charcoal-muted); margin: 4px 0 0 28px;">
                        Caja rígida protectora forrada con papel kraft reciclado, lazo de fibra de alpaca y código QR impreso en sello de cera.
                    </p>
                </div>

                {{-- Botón de Acción --}}
                <button type="submit" class="btn btn-primary btn-block" style="padding: 14px; font-size: 1rem; box-shadow: 0 4px 14px rgba(184,80,48,0.25);">
                    🛍️ Agregar a la Bolsa con Dedicatoria
                </button>
            </div>

            {{-- Columna Derecha: Vista Previa en Vivo (Live Card Preview) --}}
            <div style="position: sticky; top: 100px;">
                <div style="text-align: center; margin-bottom: 12px;">
                    <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--color-charcoal-muted);">
                        👁️ Vista Previa en Vivo de tu Tarjeta
                    </span>
                </div>

                {{-- Tarjeta Simulada --}}
                <div id="tarjeta-preview" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 2px dashed #f59e0b; border-radius: var(--radius-md); padding: 26px; box-shadow: var(--shadow-md); transition: all 0.3s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(0,0,0,0.08); padding-bottom: 12px; margin-bottom: 16px;">
                        <span id="preview-seal" style="font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; color: #78350f;">
                            ☀️ CARIÑO ANDINO & SOL DE LOS INCAS
                        </span>
                        <span style="font-size: 0.7rem; font-family: monospace; color: #92400e;">CUSCO · PERÚ</span>
                    </div>

                    {{-- Miniatura de la pieza seleccionada --}}
                    <div style="display: flex; gap: 12px; align-items: center; background: rgba(255,255,255,0.7); border-radius: var(--radius-sm); padding: 10px; margin-bottom: 16px; border: 1px solid rgba(0,0,0,0.05);">
                        <img id="preview-prod-img" src="{{ $productoBase->imagen_url ?? 'https://images.unsplash.com/photo-1578749556568-bc2c40e68b61?auto=format&fit=crop&w=400&q=80' }}" alt="Pieza" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                        <div>
                            <div id="preview-prod-name" style="font-size: 0.82rem; font-weight: 700; color: var(--color-charcoal-dark);">
                                {{ $productoBase->nombre_prod ?? 'Obra de Arte Andino' }}
                            </div>
                            <div id="preview-prod-taller" style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                {{ $productoBase->artesano?->nombre_completo ?? 'Taller Artesanal' }} · <b id="preview-prod-price" style="color:#059669;">S/ {{ number_format($productoBase->precio_efectivo ?? 100, 2) }}</b>
                            </div>
                        </div>
                    </div>

                    {{-- Mensaje --}}
                    <div style="margin-bottom: 18px;">
                        <div style="font-size: 0.78rem; color: #78350f; font-weight: 700; margin-bottom: 4px;">
                            Para: <span id="preview-destinatario">Camila Valdivia</span>
                        </div>
                        <p id="preview-mensaje" style="font-family: var(--font-serif); font-size: 0.95rem; font-style: italic; color: #292524; line-height: 1.5; margin: 8px 0;">
                            "Que esta pieza milenaria de los Andes te acompañe siempre, recordándote lo importante que eres para mí y la calidez de nuestras raíces cusqueñas."
                        </p>
                        <div style="font-size: 0.78rem; color: #78350f; font-weight: 700; text-align: right; margin-top: 6px;">
                            De: <span id="preview-remitente">{{ Auth::user()?->nombre ?? 'Alguien que te quiere' }}</span>
                        </div>
                    </div>

                    {{-- QR y Sello de Certificación --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(0,0,0,0.08); padding-top: 14px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=64x64&data={{ urlencode(url('/seguimiento')) }}" alt="QR" style="width: 48px; height: 48px; border-radius: 4px; border: 1px solid rgba(0,0,0,0.1); background:#fff; padding:2px;">
                            <div style="font-size: 0.68rem; color: #78350f; line-height: 1.2;">
                                <strong>📱 QR Digital</strong><br>
                                Escanea para ver dedicatoria y trazabilidad
                            </div>
                        </div>
                        <span style="font-size: 0.72rem; color: var(--color-fairtrade-green); font-weight: 700;">
                            ✓ 100% Auténtico
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputDest = document.getElementById('destinatario');
    const inputRemit = document.getElementById('remitente');
    const inputMsg = document.getElementById('mensaje_dedicatoria');

    const previewDest = document.getElementById('preview-destinatario');
    const previewRemit = document.getElementById('preview-remitente');
    const previewMsg = document.getElementById('preview-mensaje');

    const previewProdImg = document.getElementById('preview-prod-img');
    const previewProdName = document.getElementById('preview-prod-name');
    const previewProdTaller = document.getElementById('preview-prod-taller');
    const previewProdPrice = document.getElementById('preview-prod-price');

    const previewCard = document.getElementById('tarjeta-preview');
    const previewSeal = document.getElementById('preview-seal');

    inputDest.addEventListener('input', () => {
        previewDest.textContent = inputDest.value || 'Destinatario Especial';
    });

    inputRemit.addEventListener('input', () => {
        previewRemit.textContent = inputRemit.value || 'Alguien que te quiere';
    });

    inputMsg.addEventListener('input', () => {
        previewMsg.textContent = '"' + (inputMsg.value || 'Con todo mi cariño desde Cusco.') + '"';
    });

    // Cambio de producto
    document.querySelectorAll('.producto-card-opt').forEach(opt => {
        opt.addEventListener('click', function() {
            document.querySelectorAll('.producto-card-opt').forEach(o => {
                o.style.borderColor = '#e2e8f0';
                o.style.background = '#fff';
            });
            this.style.borderColor = 'var(--color-earth-primary)';
            this.style.background = '#fff8f0';

            previewProdName.textContent = this.dataset.nombre;
            previewProdPrice.textContent = 'S/ ' + this.dataset.precio;
            previewProdImg.src = this.dataset.img;
            previewProdTaller.innerHTML = this.dataset.taller + ' · <b style="color:#059669;">S/ ' + this.dataset.precio + '</b>';
        });
    });

    // Cambio de estilo de tarjeta
    document.querySelectorAll('.estilo-tarjeta-opt').forEach(opt => {
        opt.addEventListener('click', function() {
            document.querySelectorAll('.estilo-tarjeta-opt').forEach(o => {
                o.style.borderColor = '#e2e8f0';
                o.style.background = '#fff';
            });
            this.style.borderColor = this.dataset.borde;
            this.style.background = this.dataset.color;

            previewCard.style.background = this.dataset.color;
            previewCard.style.borderColor = this.dataset.borde;
            previewSeal.textContent = this.dataset.icon + ' ' + this.dataset.nombre.toUpperCase();
        });
    });
});
</script>
@endpush
@endsection
