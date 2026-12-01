@extends('layouts.app')

@section('title', 'Personalizar Inicio (CMS) | Panel HUB Portal del Artesano')

@push('styles')
<style>
    .cms-hero {
        background: linear-gradient(135deg, #2C1E14 0%, #5B341E 100%);
        color: #fff;
        border-radius: var(--radius-md);
        padding: 24px 28px;
        margin-bottom: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: var(--shadow-md);
    }
    .cms-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 20px;
        border-bottom: 2px solid var(--color-cream-border);
        padding-bottom: 10px;
    }
    .cms-tab-btn {
        background: #fff;
        border: 1.5px solid var(--color-cream-border);
        color: var(--color-charcoal-dark);
        padding: 10px 18px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .cms-tab-btn:hover {
        border-color: var(--color-earth-primary);
        background: #FFF9EE;
    }
    .cms-tab-btn.active {
        background: var(--color-earth-primary);
        color: #fff;
        border-color: var(--color-earth-primary);
        box-shadow: 0 4px 12px rgba(139, 90, 43, 0.28);
    }
    .cms-panel {
        display: none;
    }
    .cms-panel.active {
        display: block;
    }
    .cms-card {
        background: #fff;
        border: 1px solid var(--color-cream-border);
        border-radius: var(--radius-md);
        padding: 22px;
        margin-bottom: 20px;
        box-shadow: var(--shadow-sm);
    }
    .cms-card-title {
        font-family: var(--font-serif);
        font-size: 1.25rem;
        color: var(--color-charcoal-dark);
        margin: 0 0 6px;
    }
    .cms-item-row {
        background: #FCF9F4;
        border: 1.5px solid #E7D9C6;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 14px;
        display: grid;
        grid-template-columns: 150px 1fr;
        gap: 18px;
        align-items: start;
    }
    .cms-thumb-box {
        width: 150px;
        height: 118px;
        border-radius: 10px;
        overflow: hidden;
        border: 1.5px solid #D7C4AA;
        background: #EFE7DB;
        position: relative;
    }
    .cms-thumb-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .cms-grid-2 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
    }
    .cms-field label {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--color-charcoal-dark);
        margin-bottom: 4px;
    }
    .cms-field input[type="text"],
    .cms-field input[type="url"],
    .cms-field input[type="number"],
    .cms-field select,
    .cms-field textarea {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #D5C7B4;
        border-radius: 8px;
        font-size: 0.86rem;
        background: #fff;
    }
    .cms-toggle-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #F8F3EA;
        border: 1px solid #DFCDBA;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
    }
    .hero-prod-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 10px;
        max-height: 320px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid var(--color-cream-border);
        border-radius: 10px;
        background: #FAF7F1;
    }
    .hero-prod-pick {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #fff;
        border: 1.5px solid #E5D7C5;
        border-radius: 8px;
        padding: 8px;
        cursor: pointer;
        font-size: 0.8rem;
    }
    .hero-prod-pick:has(input:checked) {
        border-color: var(--color-earth-primary);
        background: #FFF8EC;
    }
    .hero-prod-pick img {
        width: 44px;
        height: 44px;
        object-fit: cover;
        border-radius: 6px;
        flex-shrink: 0;
    }
    @media (max-width: 720px) {
        .cms-item-row {
            grid-template-columns: 1fr;
        }
        .cms-thumb-box {
            width: 100%;
            height: 160px;
        }
    }
</style>
@endpush

@section('content')
@php
    $activeTab = request('tab', 'categorias');
    if (! in_array($activeTab, ['categorias', 'carrusel', 'promociones', 'general'], true)) {
        $activeTab = 'categorias';
    }
@endphp

<div class="container" style="padding-top: 24px; padding-bottom: 64px;">
    <!-- Cabecera del Personalizador -->
    <div class="cms-hero">
        <div style="max-width: 680px;">
            <span class="badge" style="background: rgba(245, 158, 11, 0.22); color: #FCD34D; border: 1px solid rgba(245,158,11,0.45); font-size: 0.76rem; padding: 4px 12px;">
                🎨 CMS Visual Exclusivo · Administrador HUB
            </span>
            <h1 style="font-family: var(--font-serif); font-size: 1.9rem; color: #fff; margin: 8px 0 6px;">
                Personalizar Página de Inicio
            </h1>
            <p style="color: rgba(255,255,255,0.84); font-size: 0.9rem; margin: 0;">
                Controla en tiempo real las imágenes de especialidades, el carrusel principal, promociones activas, barra superior, banners de campaña y secciones visibles del portal.
            </p>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <a href="{{ route('home') }}" target="_blank" class="btn btn-sm" style="background: #10B981; color: #fff; font-weight: 700; padding: 9px 14px;">
                👁️ Ver Inicio en Vivo ↗
            </a>
            <form action="{{ route('admin.home_custom.restaurar') }}" method="POST" style="display: inline;" onsubmit="return confirm('¿Seguro que deseas restaurar todos los textos, imágenes y ajustes del inicio a sus valores predeterminados?');">
                @csrf
                <button type="submit" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.32); font-weight: 600; padding: 9px 12px;">
                    ↺ Restaurar Fábrica
                </button>
            </form>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">
                ← Panel HUB
            </a>
        </div>
    </div>

    <!-- Pestañas de Personalización -->
    <div class="cms-tabs" role="tablist">
        <button type="button" class="cms-tab-btn {{ $activeTab === 'categorias' ? 'active' : '' }}" data-tab="categorias">
            🖼️ Imágenes & Especialidades
        </button>
        <button type="button" class="cms-tab-btn {{ $activeTab === 'carrusel' ? 'active' : '' }}" data-tab="carrusel">
            🎠 Carrusel & Vitrina
        </button>
        <button type="button" class="cms-tab-btn {{ $activeTab === 'promociones' ? 'active' : '' }}" data-tab="promociones">
            🔥 Promociones & Ofertas
        </button>
        <button type="button" class="cms-tab-btn {{ $activeTab === 'general' ? 'active' : '' }}" data-tab="general">
            📢 Barra Superior, Banner & Secciones
        </button>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: IMÁGENES ESTÁTICAS Y TARJETAS DE ESPECIALIDADES                --}}
    {{-- ===================================================================== --}}
    <div id="tab-categorias" class="cms-panel {{ $activeTab === 'categorias' ? 'active' : '' }}">
        <form action="{{ route('admin.home_custom.categorias') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <h2 class="cms-card-title">Encabezado de «Especialidades de Nuestra Tierra»</h2>
                        <p style="font-size: 0.84rem; color: var(--color-charcoal-muted); margin: 0;">
                            Personaliza el título de la sección y decide si se muestra en la página de inicio.
                        </p>
                    </div>
                    <label class="cms-toggle-pill">
                        <input type="checkbox" name="cat_visible" value="1" {{ !empty($config['categorias_section']['visible']) ? 'checked' : '' }}>
                        Mostrar esta sección en Inicio
                    </label>
                </div>

                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Etiqueta superior (Tag):</label>
                        <input type="text" name="cat_tag" value="{{ $config['categorias_section']['tag'] ?? 'Herencia Viva' }}">
                    </div>
                    <div class="cms-field">
                        <label>Título principal de la sección *:</label>
                        <input type="text" name="cat_titulo" value="{{ $config['categorias_section']['titulo'] ?? 'Especialidades de Nuestra Tierra' }}" required>
                    </div>
                </div>
            </div>

            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                    <div>
                        <h2 class="cms-card-title">Tarjetas e Imágenes Estáticas</h2>
                        <p style="font-size: 0.84rem; color: var(--color-charcoal-muted); margin: 0;">
                            Puedes subir una foto desde tu PC/celular (JPG, PNG, WEBP) o pegar una URL externa.
                        </p>
                    </div>
                    <button type="button" class="btn btn-outline-earth btn-sm" onclick="agregarTarjetaCategoria()">
                        + Agregar Nueva Tarjeta
                    </button>
                </div>

                <div id="categorias-list-container">
                    @foreach($config['categorias'] as $idx => $cat)
                        <div class="cms-item-row" data-cat-row>
                            <div>
                                <div class="cms-thumb-box">
                                    <img src="{{ $cat['imagen'] }}" alt="{{ $cat['nombre'] }}" id="cat-preview-{{ $idx }}">
                                </div>
                                <div style="margin-top: 8px;">
                                    <label style="font-size: 0.72rem; font-weight: 700; color: var(--color-earth-primary); display: block; margin-bottom: 3px;">
                                        📤 Subir nueva foto:
                                    </label>
                                    <input type="file" name="categoria_imagenes[{{ $idx }}]" accept="image/*" style="font-size: 0.72rem; width: 100%;" onchange="previewUploadedImage(this, 'cat-preview-{{ $idx }}')">
                                </div>
                            </div>

                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                                    <strong style="color: var(--color-earth-primary); font-size: 0.9rem;">Tarjeta #{{ $idx + 1 }}</strong>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <label style="font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                                            <input type="checkbox" name="categorias[{{ $idx }}][activo]" value="1" {{ ($cat['activo'] ?? true) ? 'checked' : '' }}>
                                            Visible
                                        </label>
                                        <button type="button" class="btn btn-sm" style="background: #fff5f5; color: #dc2626; border: 1px solid #fecaca; font-size: 0.72rem; padding: 3px 8px;" onclick="eliminarFilaCms(this)">
                                            🗑️ Quitar
                                        </button>
                                    </div>
                                </div>

                                <div class="cms-grid-2">
                                    <div class="cms-field">
                                        <label>Título de la tarjeta *:</label>
                                        <input type="text" name="categorias[{{ $idx }}][nombre]" value="{{ $cat['nombre'] }}" required>
                                    </div>
                                    <div class="cms-field">
                                        <label>Categoría que filtra al hacer clic:</label>
                                        <select name="categorias[{{ $idx }}][filtro]">
                                            @foreach($filtrosDisponibles as $val => $lbl)
                                                <option value="{{ $val }}" {{ ($cat['filtro'] ?? '') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="cms-field">
                                        <label>Etiqueta / Badge opcional (ej. Hasta -20%):</label>
                                        <input type="text" name="categorias[{{ $idx }}][badge]" value="{{ $cat['badge'] ?? '' }}" placeholder="Opcional">
                                    </div>
                                    <div class="cms-field">
                                        <label>URL de imagen (si no subes archivo):</label>
                                        <input type="text" name="categorias[{{ $idx }}][imagen]" value="{{ $cat['imagen'] }}" oninput="document.getElementById('cat-preview-{{ $idx }}').src = this.value">
                                    </div>
                                </div>

                                <div class="cms-field" style="margin-top: 10px;">
                                    <label>Descripción corta:</label>
                                    <input type="text" name="categorias[{{ $idx }}][subtitulo]" value="{{ $cat['subtitulo'] ?? '' }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">
                        💾 Guardar Tarjetas e Imágenes
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: CARRUSEL PRINCIPAL (HERO SLIDER) & VITRINA                     --}}
    {{-- ===================================================================== --}}
    <div id="tab-carrusel" class="cms-panel {{ $activeTab === 'carrusel' ? 'active' : '' }}">
        <form action="{{ route('admin.home_custom.carrusel') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <h2 class="cms-card-title">Carrusel Principal (Hero Slider Superior)</h2>
                        <p style="font-size: 0.84rem; color: var(--color-charcoal-muted); margin: 0;">
                            Elige si el carrusel muestra productos seleccionados, banners personalizados propios o una combinación de ambos.
                        </p>
                    </div>
                    <label class="cms-toggle-pill">
                        <input type="checkbox" name="hero_visible" value="1" {{ !empty($config['hero']['visible']) ? 'checked' : '' }}>
                        Mostrar Hero Slider en Inicio
                    </label>
                </div>

                <div class="cms-field" style="max-width: 420px; margin-bottom: 18px;">
                    <label>Modo de contenido del Carrusel Principal:</label>
                    <select name="hero_modo">
                        <option value="auto" {{ ($config['hero']['modo'] ?? 'auto') === 'auto' ? 'selected' : '' }}>
                            🛍️ Productos del catálogo (seleccionados abajo o automático)
                        </option>
                        <option value="mixed" {{ ($config['hero']['modo'] ?? '') === 'mixed' ? 'selected' : '' }}>
                            ✨ Mixto (Banners personalizados primero + Productos del catálogo)
                        </option>
                        <option value="custom_only" {{ ($config['hero']['modo'] ?? '') === 'custom_only' ? 'selected' : '' }}>
                            🖼️ Solo Banners Personalizados (creados abajo)
                        </option>
                    </select>
                </div>

                <!-- Banners Personalizados del Hero -->
                <div style="border-top: 1px solid var(--color-cream-border); padding-top: 16px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                        <div>
                            <h3 style="font-family: var(--font-serif); font-size: 1.05rem; margin: 0;">Banners / Diapositivas Personalizadas del Carrusel</h3>
                            <span style="font-size: 0.78rem; color: var(--color-charcoal-muted);">Útiles para campañas especiales (Inti Raymi, Cyber Cusco, Fiestas Patrias, etc.). Se muestran en modo «Mixto» o «Solo Banners».</span>
                        </div>
                        <button type="button" class="btn btn-outline-earth btn-sm" onclick="agregarSlidePersonalizado()">
                            + Agregar Banner al Carrusel
                        </button>
                    </div>

                    <div id="hero-slides-container">
                        @forelse(($config['hero']['custom_slides'] ?? []) as $sIdx => $slide)
                            <div class="cms-item-row" data-slide-row>
                                <div>
                                    <div class="cms-thumb-box">
                                        <img src="{{ $slide['imagen'] ?: 'https://images.unsplash.com/photo-1587595431973-160d0d94add1?auto=format&fit=crop&w=800&q=80' }}" alt="Slide" id="slide-preview-{{ $sIdx }}">
                                    </div>
                                    <div style="margin-top: 8px;">
                                        <label style="font-size: 0.72rem; font-weight: 700; color: var(--color-earth-primary); display: block; margin-bottom: 3px;">
                                            📤 Subir imagen banner:
                                        </label>
                                        <input type="file" name="slide_imagenes[{{ $sIdx }}]" accept="image/*" style="font-size: 0.72rem; width: 100%;" onchange="previewUploadedImage(this, 'slide-preview-{{ $sIdx }}')">
                                    </div>
                                </div>

                                <div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <strong style="color: var(--color-earth-primary); font-size: 0.88rem;">Banner #{{ $sIdx + 1 }}</strong>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <label style="font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                                                <input type="checkbox" name="custom_slides[{{ $sIdx }}][activo]" value="1" {{ ($slide['activo'] ?? true) ? 'checked' : '' }}>
                                                Activo
                                            </label>
                                            <button type="button" class="btn btn-sm" style="background: #fff5f5; color: #dc2626; border: 1px solid #fecaca; font-size: 0.72rem; padding: 3px 8px;" onclick="eliminarFilaCms(this)">
                                                🗑️ Quitar
                                            </button>
                                        </div>
                                    </div>
                                    <div class="cms-grid-2">
                                        <div class="cms-field">
                                            <label>Etiqueta superior (Badge):</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][badge]" value="{{ $slide['badge'] ?? '' }}">
                                        </div>
                                        <div class="cms-field">
                                            <label>Título principal del banner *:</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][titulo]" value="{{ $slide['titulo'] ?? '' }}" required>
                                        </div>
                                        <div class="cms-field">
                                            <label>Texto del botón:</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][boton_texto]" value="{{ $slide['boton_texto'] ?? 'Ver Promoción →' }}">
                                        </div>
                                        <div class="cms-field">
                                            <label>Enlace del botón:</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][boton_url]" value="{{ $slide['boton_url'] ?? '/catalogo?categoria=Ofertas' }}">
                                        </div>
                                    </div>
                                    <div class="cms-grid-2" style="margin-top: 8px;">
                                        <div class="cms-field">
                                            <label>Subtítulo / Descripción:</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][subtitulo]" value="{{ $slide['subtitulo'] ?? '' }}">
                                        </div>
                                        <div class="cms-field">
                                            <label>URL de imagen (si no subes archivo):</label>
                                            <input type="text" name="custom_slides[{{ $sIdx }}][imagen]" value="{{ $slide['imagen'] ?? '' }}" oninput="document.getElementById('slide-preview-{{ $sIdx }}').src = this.value">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p id="no-slides-msg" style="font-size: 0.84rem; color: var(--color-charcoal-muted); background: #FAF7F2; padding: 14px; border-radius: 8px; border: 1px dashed #D8C7B2;">
                                Aún no has creado banners personalizados. Haz clic en <strong>«+ Agregar Banner al Carrusel»</strong> si deseas añadir uno.
                            </p>
                        @endforelse
                    </div>
                </div>

                <!-- Selector de Productos del Hero -->
                <div style="border-top: 1px solid var(--color-cream-border); padding-top: 16px;">
                    <h3 style="font-family: var(--font-serif); font-size: 1.05rem; margin: 0 0 4px;">
                        Productos Seleccionados para el Carrusel Principal
                    </h3>
                    <p style="font-size: 0.8rem; color: var(--color-charcoal-muted); margin: 0 0 10px;">
                        Marca los productos específicos que quieres destacar en el carrusel principal. Si no marcas ninguno, el portal elegirá automáticamente 3 ofertas + 3 obras destacadas.
                    </p>

                    @php
                        $selectedHeroIds = $config['hero']['producto_ids'] ?? [];
                    @endphp
                    <div class="hero-prod-grid">
                        @foreach($productos->where('aprobado_hub', true) as $p)
                            <label class="hero-prod-pick">
                                <input type="checkbox" name="hero_producto_ids[]" value="{{ $p->id }}" {{ in_array($p->id, $selectedHeroIds) ? 'checked' : '' }}>
                                <img src="{{ $p->imagen_url }}" alt="{{ $p->nombre_prod }}">
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $p->nombre_prod }}</div>
                                    <div style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                        {{ $p->categoria }} · S/ {{ number_format($p->precio_efectivo, 2) }}
                                        @if($p->en_oferta) <span style="color: #dc2626; font-weight: 700;">🔥 Oferta</span> @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Textos de la Vitrina Carrusel de Obras -->
            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <h2 class="cms-card-title">Carrusel Horizontal: «Todas las Obras & Ofertas»</h2>
                        <p style="font-size: 0.84rem; color: var(--color-charcoal-muted); margin: 0;">
                            Personaliza el título, etiqueta y descripción del carrusel interactivo de productos.
                        </p>
                    </div>
                    <label class="cms-toggle-pill">
                        <input type="checkbox" name="vitrina_visible" value="1" {{ !empty($config['vitrina']['visible']) ? 'checked' : '' }}>
                        Mostrar Vitrina de Obras
                    </label>
                </div>

                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Etiqueta superior:</label>
                        <input type="text" name="vitrina_tag" value="{{ $config['vitrina']['tag'] ?? 'Vitrina en Vivo · Cusco a tu Hogar' }}">
                    </div>
                    <div class="cms-field">
                        <label>Título principal *:</label>
                        <input type="text" name="vitrina_titulo" value="{{ $config['vitrina']['titulo'] ?? 'Todas las Obras & Ofertas Especiales' }}" required>
                    </div>
                </div>
                <div class="cms-field" style="margin-top: 10px;">
                    <label>Descripción de la vitrina:</label>
                    <textarea name="vitrina_subtitulo" rows="2">{{ $config['vitrina']['subtitulo'] ?? '' }}</textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">
                        💾 Guardar Carrusel y Vitrina
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: GESTOR RÁPIDO DE PROMOCIONES Y OFERTAS                         --}}
    {{-- ===================================================================== --}}
    <div id="tab-promociones" class="cms-panel {{ $activeTab === 'promociones' ? 'active' : '' }}">
        <form action="{{ route('admin.home_custom.promociones') }}" method="POST">
            @csrf

            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                    <div>
                        <h2 class="cms-card-title">🔥 Gestor Rápido de Promociones del Inicio y Catálogo</h2>
                        <p style="font-size: 0.84rem; color: var(--color-charcoal-muted); margin: 0;">
                            Activa o desactiva ofertas, define el porcentaje de descuento y personaliza la etiqueta promocional en 1 clic.
                        </p>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        💾 Aplicar Promociones
                    </button>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pieza</th>
                                <th>Categoría</th>
                                <th>Precio Regular</th>
                                <th style="width: 110px;">En Oferta</th>
                                <th style="width: 115px;">% Desc.</th>
                                <th>Precio Oferta</th>
                                <th>Etiqueta Promocional</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($productos as $prod)
                                <tr data-promo-row data-base-price="{{ $prod->precio }}">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <img src="{{ $prod->imagen_url }}" alt="{{ $prod->nombre_prod }}" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px;">
                                            <div>
                                                <strong style="font-size: 0.86rem;">{{ $prod->nombre_prod }}</strong>
                                                <div style="font-size: 0.72rem; color: var(--color-charcoal-muted);">
                                                    {{ $prod->artesano?->nombre_completo ?? 'Taller Cusco' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info">{{ $prod->categoria }}</span></td>
                                    <td><strong>S/ {{ number_format($prod->precio, 2) }}</strong></td>
                                    <td>
                                        <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; cursor: pointer; font-size: 0.82rem;">
                                            <input type="checkbox"
                                                   name="promos[{{ $prod->id }}][en_oferta]"
                                                   value="1"
                                                   class="promo-toggle-cb"
                                                   {{ $prod->en_oferta ? 'checked' : '' }}
                                                   onchange="recalcularPrecioOfertaRow(this)">
                                            <span>Activa</span>
                                        </label>
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="promos[{{ $prod->id }}][descuento_porcentaje]"
                                               value="{{ $prod->en_oferta ? ($prod->porcentaje_descuento_calculado ?? $prod->descuento_porcentaje ?? 15) : 15 }}"
                                               min="1" max="90"
                                               class="promo-pct-input"
                                               style="width: 72px; padding: 5px 8px; border: 1px solid #D5C7B4; border-radius: 6px;"
                                               oninput="recalcularPrecioOfertaRow(this)"> %
                                    </td>
                                    <td>
                                        <span class="promo-price-preview" style="font-weight: 700; color: {{ $prod->en_oferta ? '#dc2626' : '#64748b' }};">
                                            @if($prod->en_oferta)
                                                S/ {{ number_format($prod->precio_efectivo, 2) }}
                                            @else
                                                —
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <input type="text"
                                               name="promos[{{ $prod->id }}][etiqueta_promocion]"
                                               value="{{ $prod->etiqueta_promocion ?? '' }}"
                                               placeholder="Ej. Oferta Cusco, -20% Hoy"
                                               style="width: 100%; min-width: 150px; padding: 6px 8px; border: 1px solid #D5C7B4; border-radius: 6px; font-size: 0.82rem;">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">
                        💾 Guardar Todas las Promociones
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: BARRA SUPERIOR, BANNER PROMOCIONAL Y SECCIONES                 --}}
    {{-- ===================================================================== --}}
    <div id="tab-general" class="cms-panel {{ $activeTab === 'general' ? 'active' : '' }}">
        <form action="{{ route('admin.home_custom.general') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <!-- 1. Barra Superior de Anuncios -->
            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                    <div>
                        <h2 class="cms-card-title">📢 Barra Superior de Anuncios (Todo el Sitio)</h2>
                        <p style="font-size: 0.82rem; color: var(--color-charcoal-muted); margin: 0;">
                            Franja oscura superior visible en todas las páginas del portal.
                        </p>
                    </div>
                    <label class="cms-toggle-pill">
                        <input type="checkbox" name="ann_visible" value="1" {{ !empty($config['announcement']['visible']) ? 'checked' : '' }}>
                        Mostrar barra superior
                    </label>
                </div>

                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Texto destacado (dorado):</label>
                        <input type="text" name="ann_highlight" value="{{ $config['announcement']['highlight'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Mensaje principal:</label>
                        <input type="text" name="ann_message" value="{{ $config['announcement']['message'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Etiqueta derecha 1:</label>
                        <input type="text" name="ann_right_1" value="{{ $config['announcement']['right_1'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Etiqueta derecha 2:</label>
                        <input type="text" name="ann_right_2" value="{{ $config['announcement']['right_2'] ?? '' }}">
                    </div>
                </div>
            </div>

            <!-- 2. Banner Promocional Especial (Opcional) -->
            <div class="cms-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                    <div>
                        <h2 class="cms-card-title">🎯 Banner Promocional de Campaña (Opcional)</h2>
                        <p style="font-size: 0.82rem; color: var(--color-charcoal-muted); margin: 0;">
                            Activa un banner llamativo en el Inicio para campañas de temporada, ferias o descuentos flash.
                        </p>
                    </div>
                    <label class="cms-toggle-pill">
                        <input type="checkbox" name="promo_visible" value="1" {{ !empty($config['promo_banner']['visible']) ? 'checked' : '' }}>
                        Activar Banner Promocional
                    </label>
                </div>

                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Etiqueta / Badge:</label>
                        <input type="text" name="promo_badge" value="{{ $config['promo_banner']['badge'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Título del banner:</label>
                        <input type="text" name="promo_titulo" value="{{ $config['promo_banner']['titulo'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Texto del botón:</label>
                        <input type="text" name="promo_boton_texto" value="{{ $config['promo_banner']['boton_texto'] ?? '' }}">
                    </div>
                    <div class="cms-field">
                        <label>Enlace del botón:</label>
                        <input type="text" name="promo_boton_url" value="{{ $config['promo_banner']['boton_url'] ?? '/catalogo?categoria=Ofertas' }}">
                    </div>
                </div>

                <div class="cms-field" style="margin-top: 10px;">
                    <label>Subtítulo del banner:</label>
                    <input type="text" name="promo_subtitulo" value="{{ $config['promo_banner']['subtitulo'] ?? '' }}">
                </div>

                <div class="cms-grid-2" style="margin-top: 10px;">
                    <div class="cms-field">
                        <label>URL de imagen de fondo (opcional):</label>
                        <input type="text" name="promo_imagen" value="{{ $config['promo_banner']['imagen'] ?? '' }}" placeholder="https://... o vacío para degradado andino">
                    </div>
                    <div class="cms-field">
                        <label>O subir imagen de fondo (JPG/PNG/WEBP):</label>
                        <input type="file" name="promo_imagen_file" accept="image/*" style="font-size: 0.82rem;">
                    </div>
                </div>
            </div>

            <!-- 3. Textos y Visibilidad de las demás secciones del Inicio -->
            <div class="cms-card">
                <h2 class="cms-card-title">🧩 Secciones del Inicio (Títulos y Visibilidad)</h2>

                <div style="border-bottom: 1px solid var(--color-cream-border); padding: 12px 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <strong>Bloque «¿Cómo Funciona el Portal del Artesano?»</strong>
                        <label class="cms-toggle-pill">
                            <input type="checkbox" name="modelo_visible" value="1" {{ !empty($config['modelo']['visible']) ? 'checked' : '' }}>
                            Mostrar
                        </label>
                    </div>
                    <div class="cms-grid-2">
                        <div class="cms-field">
                            <label>Etiqueta:</label>
                            <input type="text" name="modelo_tag" value="{{ $config['modelo']['tag'] ?? '' }}">
                        </div>
                        <div class="cms-field">
                            <label>Título:</label>
                            <input type="text" name="modelo_titulo" value="{{ $config['modelo']['titulo'] ?? '' }}">
                        </div>
                    </div>
                    <div class="cms-field" style="margin-top: 8px;">
                        <label>Subtítulo:</label>
                        <input type="text" name="modelo_subtitulo" value="{{ $config['modelo']['subtitulo'] ?? '' }}">
                    </div>
                </div>

                <div style="border-bottom: 1px solid var(--color-cream-border); padding: 14px 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <strong>Bloque «Obras Maestras Recientes»</strong>
                        <label class="cms-toggle-pill">
                            <input type="checkbox" name="dest_visible" value="1" {{ !empty($config['destacados']['visible']) ? 'checked' : '' }}>
                            Mostrar
                        </label>
                    </div>
                    <div class="cms-grid-2">
                        <div class="cms-field">
                            <label>Etiqueta:</label>
                            <input type="text" name="dest_tag" value="{{ $config['destacados']['tag'] ?? '' }}">
                        </div>
                        <div class="cms-field">
                            <label>Título:</label>
                            <input type="text" name="dest_titulo" value="{{ $config['destacados']['titulo'] ?? '' }}">
                        </div>
                        <div class="cms-field">
                            <label>Cantidad de obras a mostrar:</label>
                            <select name="dest_cantidad">
                                @foreach([3, 6, 9, 12] as $cant)
                                    <option value="{{ $cant }}" {{ (int)($config['destacados']['cantidad'] ?? 6) === $cant ? 'selected' : '' }}>{{ $cant }} obras</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cms-field">
                            <label>Subtítulo:</label>
                            <input type="text" name="dest_subtitulo" value="{{ $config['destacados']['subtitulo'] ?? '' }}">
                        </div>
                    </div>
                </div>

                <div style="padding-top: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <strong>Bloque «Maestros de los Barrios y Comunidades»</strong>
                        <label class="cms-toggle-pill">
                            <input type="checkbox" name="com_visible" value="1" {{ !empty($config['comunidades']['visible']) ? 'checked' : '' }}>
                            Mostrar
                        </label>
                    </div>
                    <div class="cms-grid-2">
                        <div class="cms-field">
                            <label>Etiqueta:</label>
                            <input type="text" name="com_tag" value="{{ $config['comunidades']['tag'] ?? '' }}">
                        </div>
                        <div class="cms-field">
                            <label>Título:</label>
                            <input type="text" name="com_titulo" value="{{ $config['comunidades']['titulo'] ?? '' }}">
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        💾 Guardar Ajustes Generales
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Cambio de pestañas del personalizador
document.querySelectorAll('.cms-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.cms-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.cms-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        const panel = document.getElementById('tab-' + target);
        if (panel) panel.classList.add('active');
    });
});

// Vista previa instantánea al subir una foto local
function previewUploadedImage(input, imgId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.getElementById(imgId);
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function eliminarFilaCms(btn) {
    const row = btn.closest('.cms-item-row');
    if (row) row.remove();
}

let catIndexCounter = {{ count($config['categorias']) + 1 }};
function agregarTarjetaCategoria() {
    const idx = catIndexCounter++;
    const container = document.getElementById('categorias-list-container');
    const html = `
        <div class="cms-item-row" data-cat-row>
            <div>
                <div class="cms-thumb-box">
                    <img src="https://images.unsplash.com/photo-1513519245088-0e12902e5a38?auto=format&fit=crop&w=800&q=80" alt="Nueva categoría" id="cat-preview-${idx}">
                </div>
                <div style="margin-top: 8px;">
                    <label style="font-size: 0.72rem; font-weight: 700; color: var(--color-earth-primary); display: block; margin-bottom: 3px;">📤 Subir nueva foto:</label>
                    <input type="file" name="categoria_imagenes[${idx}]" accept="image/*" style="font-size: 0.72rem; width: 100%;" onchange="previewUploadedImage(this, 'cat-preview-${idx}')">
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="color: var(--color-earth-primary); font-size: 0.9rem;">Nueva Tarjeta</strong>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <label style="font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                            <input type="checkbox" name="categorias[${idx}][activo]" value="1" checked> Visible
                        </label>
                        <button type="button" class="btn btn-sm" style="background: #fff5f5; color: #dc2626; border: 1px solid #fecaca; font-size: 0.72rem; padding: 3px 8px;" onclick="eliminarFilaCms(this)">🗑️ Quitar</button>
                    </div>
                </div>
                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Título de la tarjeta *:</label>
                        <input type="text" name="categorias[${idx}][nombre]" placeholder="Ej. Decoración Andina" required>
                    </div>
                    <div class="cms-field">
                        <label>Categoría que filtra al hacer clic:</label>
                        <select name="categorias[${idx}][filtro]">
                            <option value="Ofertas">Ofertas & Promociones</option>
                            <option value="Textiles">Textiles</option>
                            <option value="Platería">Platería</option>
                            <option value="Cerámica">Cerámica</option>
                            <option value="Imaginería">Imaginería</option>
                            <option value="Decoración" selected>Decoración</option>
                            <option value="">Todo el catálogo</option>
                        </select>
                    </div>
                    <div class="cms-field">
                        <label>Etiqueta / Badge opcional:</label>
                        <input type="text" name="categorias[${idx}][badge]" placeholder="Opcional">
                    </div>
                    <div class="cms-field">
                        <label>URL de imagen (si no subes archivo):</label>
                        <input type="text" name="categorias[${idx}][imagen]" value="https://images.unsplash.com/photo-1513519245088-0e12902e5a38?auto=format&fit=crop&w=800&q=80" oninput="document.getElementById('cat-preview-${idx}').src = this.value">
                    </div>
                </div>
                <div class="cms-field" style="margin-top: 10px;">
                    <label>Descripción corta:</label>
                    <input type="text" name="categorias[${idx}][subtitulo]" placeholder="Descripción breve de la especialidad">
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
}

let slideIndexCounter = {{ count($config['hero']['custom_slides'] ?? []) + 1 }};
function agregarSlidePersonalizado() {
    const emptyMsg = document.getElementById('no-slides-msg');
    if (emptyMsg) emptyMsg.remove();
    const idx = slideIndexCounter++;
    const container = document.getElementById('hero-slides-container');
    const html = `
        <div class="cms-item-row" data-slide-row>
            <div>
                <div class="cms-thumb-box">
                    <img src="https://images.unsplash.com/photo-1587595431973-160d0d94add1?auto=format&fit=crop&w=800&q=80" alt="Banner" id="slide-preview-${idx}">
                </div>
                <div style="margin-top: 8px;">
                    <label style="font-size: 0.72rem; font-weight: 700; color: var(--color-earth-primary); display: block; margin-bottom: 3px;">📤 Subir imagen banner:</label>
                    <input type="file" name="slide_imagenes[${idx}]" accept="image/*" style="font-size: 0.72rem; width: 100%;" onchange="previewUploadedImage(this, 'slide-preview-${idx}')">
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <strong style="color: var(--color-earth-primary); font-size: 0.88rem;">Nuevo Banner</strong>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <label style="font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                            <input type="checkbox" name="custom_slides[${idx}][activo]" value="1" checked> Activo
                        </label>
                        <button type="button" class="btn btn-sm" style="background: #fff5f5; color: #dc2626; border: 1px solid #fecaca; font-size: 0.72rem; padding: 3px 8px;" onclick="eliminarFilaCms(this)">🗑️ Quitar</button>
                    </div>
                </div>
                <div class="cms-grid-2">
                    <div class="cms-field">
                        <label>Etiqueta superior (Badge):</label>
                        <input type="text" name="custom_slides[${idx}][badge]" value="🔥 Promoción Especial Cusco">
                    </div>
                    <div class="cms-field">
                        <label>Título principal del banner *:</label>
                        <input type="text" name="custom_slides[${idx}][titulo]" placeholder="Ej. Festival del Arte Andino -25%" required>
                    </div>
                    <div class="cms-field">
                        <label>Texto del botón:</label>
                        <input type="text" name="custom_slides[${idx}][boton_texto]" value="Ver Ofertas →">
                    </div>
                    <div class="cms-field">
                        <label>Enlace del botón:</label>
                        <input type="text" name="custom_slides[${idx}][boton_url]" value="/catalogo?categoria=Ofertas">
                    </div>
                </div>
                <div class="cms-grid-2" style="margin-top: 8px;">
                    <div class="cms-field">
                        <label>Subtítulo / Descripción:</label>
                        <input type="text" name="custom_slides[${idx}][subtitulo]" placeholder="Descripción breve de la campaña">
                    </div>
                    <div class="cms-field">
                        <label>URL de imagen (si no subes archivo):</label>
                        <input type="text" name="custom_slides[${idx}][imagen]" value="https://images.unsplash.com/photo-1587595431973-160d0d94add1?auto=format&fit=crop&w=800&q=80" oninput="document.getElementById('slide-preview-${idx}').src = this.value">
                    </div>
                </div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
}

function recalcularPrecioOfertaRow(el) {
    const row = el.closest('tr');
    const base = parseFloat(row.dataset.basePrice || '0');
    const checked = row.querySelector('.promo-toggle-cb').checked;
    const pct = parseFloat(row.querySelector('.promo-pct-input').value || '0');
    const preview = row.querySelector('.promo-price-preview');

    if (checked && pct > 0 && pct <= 90) {
        const finalPrice = (base * (1 - pct / 100)).toFixed(2);
        preview.textContent = 'S/ ' + finalPrice;
        preview.style.color = '#dc2626';
    } else {
        preview.textContent = '—';
        preview.style.color = '#64748b';
    }
}
</script>
@endpush
@endsection
