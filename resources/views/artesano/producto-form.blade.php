@extends('layouts.app')

@section('title', ($modo === 'crear' ? 'Registrar Nueva Pieza' : 'Editar Pieza') . ' | Portal del Artesano')

@php
    $dimLargo = old('dim_largo', $dimensiones['largo'] ?? '');
    $dimAncho = old('dim_ancho', $dimensiones['ancho'] ?? '');
    $dimAlto = old('dim_alto', $dimensiones['alto'] ?? '');
    $dimUnidad = old('dim_unidad', $dimensiones['unidad'] ?? 'cm');
    $dimTextoLibre = old('dim_texto_libre', $dimensiones['texto_libre'] ?? '');
    $modoLibre = old('modo_tamano', ($dimensiones['es_personalizado'] ?? false) ? 'libre' : 'recuadros') === 'libre';
    $tamanoActual = old('tamano', $producto->tamano ?? '');
@endphp

@section('content')
<div class="container" style="padding-top: 30px; padding-bottom: 60px; max-width: 800px;">
    <div style="margin-bottom: 20px;">
        <a href="{{ route('artesano.dashboard') }}" class="btn btn-secondary btn-sm">← Volver a Mi Taller</a>
    </div>

    <div style="background-color: var(--color-white); border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 30px; box-shadow: var(--shadow-sm);">
        <h1 style="font-family: var(--font-serif); font-size: 1.8rem; color: var(--color-charcoal-dark); margin-bottom: 10px;">
            {{ $modo === 'crear' ? 'Registrar Nueva Pieza de Arte' : 'Actualizar Pieza: ' . $producto->nombre_prod }}
        </h1>
        <p style="font-size: 0.9rem; color: var(--color-charcoal-muted); margin-bottom: 24px;">
            Todas las piezas nuevas o con cambio de precio pasan por el proceso de curaduría y validación del HUB Logístico de Cusco antes de publicarse en la vitrina internacional.
        </p>

        <form action="{{ $modo === 'crear' ? route('artesano.productos.store') : route('artesano.productos.update', $producto->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($modo === 'editar')
                @method('PUT')
            @endif

            @if ($errors->any())
                <div style="background-color: #FDEDEC; border-left: 4px solid var(--color-danger); padding: 14px 18px; border-radius: var(--radius-sm); margin-bottom: 20px;">
                    <p style="font-weight: 600; color: var(--color-danger); margin-bottom: 6px;">Por favor verifica los siguientes campos:</p>
                    <ul style="margin: 0; padding-left: 20px; font-size: 0.85rem; color: #78281F;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="form-group">
                <label for="nombre_prod" class="form-label">Nombre de la Pieza Tradicional *:</label>
                <input type="text" 
                       name="nombre_prod" 
                       id="nombre_prod" 
                       class="form-control" 
                       value="{{ old('nombre_prod', $producto->nombre_prod ?? '') }}" 
                       required 
                       placeholder="Ej. Poncho Ceremonial en Baby Alpaca con Pallay">
            </div>

            <div class="form-row-2col">
                <div class="form-group">
                    <label for="categoria" class="form-label">Categoría *:</label>
                    <select name="categoria" id="categoria" class="form-control" required>
                        @foreach(['Textiles', 'Platería', 'Cerámica', 'Imaginería', 'Decoración'] as $cat)
                            <option value="{{ $cat }}" {{ old('categoria', $producto->categoria ?? '') === $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="subtipo" class="form-label">Subtipo (asignado según categoría):</label>
                    <select name="subtipo"
                            id="subtipo"
                            class="form-control"
                            data-initial="{{ old('subtipo', $producto->subtipo ?? '') }}">
                    </select>
                </div>
            </div>

            <div class="form-row-2col">
                <div class="form-group">
                    <label for="precio" class="form-label">Precio Base Justo (PEN S/) *:</label>
                    <input type="number" 
                           step="0.50" 
                           min="5" 
                           name="precio" 
                           id="precio" 
                           class="form-control" 
                           value="{{ old('precio', $producto->precio ?? '') }}" 
                           required 
                           placeholder="Ej. 180.00">
                    <span style="font-size: 0.78rem; color: var(--color-fairtrade-green);">
                        Recibirás directamente el 84% del valor de venta (6% HUB Central y 10% Reparto Express).
                    </span>
                </div>

                <div class="form-group">
                    <label for="stock" class="form-label">Stock Disponible en Taller *:</label>
                    <input type="number" 
                           min="0" 
                           name="stock" 
                           id="stock" 
                           class="form-control" 
                           value="{{ old('stock', $producto->stock ?? 1) }}" 
                           required>
                </div>
            </div>

            <div class="form-group">
                <label for="colores" class="form-label">Pigmentación / Colores:</label>
                <input type="text" 
                       name="colores" 
                       id="colores" 
                       class="form-control" 
                       value="{{ old('colores', $producto->colores ?? '') }}" 
                       placeholder="Ej. Cochinilla, Vicuña natural">
            </div>

            <div class="form-group">
                <label for="materiales_origen" class="form-label">Materiales Empleados y Origen Andino *:</label>
                <input type="text" 
                       name="materiales_origen" 
                       id="materiales_origen" 
                       class="form-control" 
                       value="{{ old('materiales_origen', $producto->materiales_origen ?? '') }}" 
                       required 
                       placeholder="Ej. Lana 100% Baby Alpaca virgen, tintes de chilca y qolle">
            </div>

            <div class="form-group">
                <label for="descripcion_prod" class="form-label">Descripción Cultural y Técnica Artesanal *:</label>
                <textarea name="descripcion_prod" 
                          id="descripcion_prod" 
                          rows="4" 
                          class="form-control" 
                          required 
                          placeholder="Describe el significado de la iconografía, el tiempo de elaboración y las técnicas empleadas...">{{ old('descripcion_prod', $producto->descripcion_prod ?? '') }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <span>Fotografía de la Obra Artesanal *:</span>
                    <span style="font-size: 0.78rem; color: var(--color-terracotta); font-weight: 600;">Formatos: JPG, PNG, WEBP (Máx. 5MB)</span>
                </label>

                <!-- Caja de Subida de Archivo con Previsualización -->
                <div class="upload-dropzone" id="upload-dropzone" style="border: 2px dashed var(--color-cream-border); border-radius: var(--radius-md); padding: 24px 16px; text-align: center; background-color: var(--color-cream-surface); cursor: pointer; transition: var(--transition); position: relative;">
                    <input type="file" 
                           name="imagen_archivo" 
                           id="imagen_archivo" 
                           accept="image/jpeg,image/png,image/jpg,image/webp,image/gif" 
                           style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 5;"
                           {{ $modo === 'crear' && !old('imagen_url') ? 'required' : '' }}>
                    
                    <div id="upload-placeholder" style="{{ isset($producto) && $producto->imagen_url ? 'display: none;' : '' }}">
                        <div style="font-size: 2.2rem; margin-bottom: 8px;">📷</div>
                        <p style="font-weight: 600; color: var(--color-charcoal-dark); margin-bottom: 4px;">
                            Haz clic o arrastra aquí la fotografía de tu pieza
                        </p>
                        <p style="font-size: 0.8rem; color: var(--color-charcoal-muted); margin-bottom: 12px;">
                            Se recomienda fondo neutro y buena iluminación natural para la curaduría del HUB.
                        </p>
                        <span class="btn btn-secondary btn-sm" style="pointer-events: none;">
                            Seleccionar Archivo de tu Dispositivo
                        </span>
                    </div>

                    <!-- Contenedor de previsualización inmediata -->
                    <div id="upload-preview-container" style="{{ isset($producto) && $producto->imagen_url ? 'display: block;' : 'display: none;' }}">
                        <img id="image-preview" 
                             src="{{ old('imagen_url', $producto->imagen_url ?? '') }}" 
                             alt="Vista previa de la obra" 
                             style="max-height: 220px; max-width: 100%; border-radius: var(--radius-sm); object-fit: contain; box-shadow: var(--shadow-sm); border: 1px solid var(--color-cream-border); background-color: var(--color-white); padding: 4px;">
                        <div style="margin-top: 10px;">
                            <span id="preview-file-name" style="font-size: 0.85rem; font-weight: 600; color: var(--color-earth-primary);">
                                {{ isset($producto) && $producto->imagen_url ? 'Fotografía actual registrada' : '' }}
                            </span>
                            <p style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                                (Haz clic sobre el recuadro para seleccionar una foto diferente)
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Opción complementaria: URL web externa -->
                <details style="margin-top: 12px; font-size: 0.82rem; color: var(--color-charcoal-muted);">
                    <summary style="cursor: pointer; color: var(--color-earth-primary); font-weight: 600;">
                        🔗 ¿Prefieres ingresar una URL externa de internet?
                    </summary>
                    <div style="margin-top: 8px;">
                        <input type="url" 
                               name="imagen_url" 
                               id="imagen_url" 
                               class="form-control" 
                               value="{{ old('imagen_url', $producto->imagen_url ?? '') }}" 
                               placeholder="https://images.unsplash.com/..."
                               style="font-size: 0.85rem;">
                        <span style="font-size: 0.75rem; color: var(--color-charcoal-muted);">
                            Nota: Si subes un archivo en el recuadro de arriba, este tendrá prioridad.
                        </span>
                    </div>
                </details>
            </div>

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-accent btn-block" style="padding: 14px;">
                    {{ $modo === 'crear' ? 'Enviar Pieza a Curaduría del HUB' : 'Guardar Cambios en la Pieza' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const fileInput = document.getElementById('imagen_archivo');
        const urlInput = document.getElementById('imagen_url');
        const placeholder = document.getElementById('upload-placeholder');
        const previewContainer = document.getElementById('upload-preview-container');
        const previewImg = document.getElementById('image-preview');
        const fileNameSpan = document.getElementById('preview-file-name');
        const dropzone = document.getElementById('upload-dropzone');

        if (fileInput) {
            fileInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    if (!file.type.match('image.*')) {
                        alert('Por favor selecciona un archivo de imagen válido (JPG, PNG, WEBP, GIF).');
                        fileInput.value = '';
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        alert('La imagen seleccionada supera el tamaño máximo permitido de 5MB.');
                        fileInput.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (event) {
                        previewImg.src = event.target.result;
                        fileNameSpan.textContent = 'Archivo seleccionado: ' + file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
                        placeholder.style.display = 'none';
                        previewContainer.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Resaltar caja al arrastrar archivos
            ['dragenter', 'dragover'].forEach(function(evt) {
                dropzone.addEventListener(evt, function(e) {
                    e.preventDefault();
                    dropzone.style.borderColor = 'var(--color-earth-primary)';
                    dropzone.style.backgroundColor = '#FFFFFF';
                });
            });

            ['dragleave', 'drop'].forEach(function(evt) {
                dropzone.addEventListener(evt, function(e) {
                    e.preventDefault();
                    dropzone.style.borderColor = 'var(--color-cream-border)';
                    dropzone.style.backgroundColor = 'var(--color-cream-surface)';
                });
            });
        }

        if (urlInput) {
            urlInput.addEventListener('input', function () {
                if (urlInput.value.trim() && (!fileInput.files || fileInput.files.length === 0)) {
                    previewImg.src = urlInput.value.trim();
                    fileNameSpan.textContent = 'Fotografía desde URL externa';
                    placeholder.style.display = 'none';
                    previewContainer.style.display = 'block';
                    if (fileInput) {
                        fileInput.removeAttribute('required');
                    }
                }
            });
        }

        // Sincronización automática de Subtipo según la Categoría seleccionada
        const subtiposPorCategoria = {
            'Textiles': [
                'Textil - Ropa y Prendas (Ponchos, Chullos, Chalinas)',
                'Textil - Mantas y Llicllas Tradicionales',
                'Textil - Tapices y Caminos de Mesa',
                'Textil - Accesorios y Bolsos Andinos'
            ],
            'Platería': [
                'Platería - Joyería en Plata 950 (Collares, Aretes, Anillos)',
                'Platería - Orfebrería Ceremonial',
                'Platería - Accesorios y Tupus',
                'Platería - Piezas Decorativas'
            ],
            'Cerámica': [
                'Cerámica - Decorativa (Torito de Pucará, Vasijas)',
                'Cerámica - Vajilla y Utilitario Andino',
                'Cerámica - Réplicas Ceremoniales Incas',
                'Cerámica - Escultura en Arcilla'
            ],
            'Imaginería': [
                'Imaginería - Arte Sacro (Niño Manuelito, Vírgenes)',
                'Imaginería - Retablos y Pesebres Cusqueños',
                'Imaginería - Esculturas Tradicionales',
                'Imaginería - Máscaras y Figuras Andinas'
            ],
            'Decoración': [
                'Decoración - Hogar Andino',
                'Decoración - Cuadros y Pintura Cusqueña',
                'Decoración - Tallado en Madera y Piedra',
                'Decoración - Adornos Artesanales'
            ]
        };

        const categoriaSelect = document.getElementById('categoria');
        const subtipoSelect = document.getElementById('subtipo');

        function actualizarSubtipos(usarValorInicial) {
            if (!categoriaSelect || !subtipoSelect) return;
            const cat = categoriaSelect.value;
            const opciones = subtiposPorCategoria[cat] || ['Artesanía Tradicional'];
            const valorInicial = usarValorInicial ? (subtipoSelect.dataset.initial || '').trim() : '';

            subtipoSelect.innerHTML = '';

            if (valorInicial && !opciones.includes(valorInicial)) {
                const optCustom = document.createElement('option');
                optCustom.value = valorInicial;
                optCustom.textContent = valorInicial;
                optCustom.selected = true;
                subtipoSelect.appendChild(optCustom);
            }

            opciones.forEach(function (texto, idx) {
                const opt = document.createElement('option');
                opt.value = texto;
                opt.textContent = texto;
                if (valorInicial ? (texto === valorInicial) : (idx === 0)) {
                    opt.selected = true;
                }
                subtipoSelect.appendChild(opt);
            });
        }

        if (categoriaSelect && subtipoSelect) {
            categoriaSelect.addEventListener('change', function () {
                actualizarSubtipos(false);
            });
            actualizarSubtipos(true);
        }
    });
</script>

<style>
    @media (max-width: 640px) {
        .form-row-2col {
            grid-template-columns: 1fr !important;
        }
    }
</style>
@endsection
