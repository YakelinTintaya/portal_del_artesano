@extends('layouts.app')

@section('title', 'Directorio de Talleres y Maestros Artesanos | Portal del Artesano Cusco')

@push('styles')
<style>
    .talleres-hero {
        background: linear-gradient(135deg, rgba(74, 30, 24, 0.95) 0%, rgba(139, 44, 26, 0.92) 100%),
                    url('https://images.unsplash.com/photo-1526392060635-9d6019884377?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
        color: #fff;
        padding: 50px 20px;
        text-align: center;
        border-radius: var(--radius-md);
        margin-bottom: 36px;
        box-shadow: var(--shadow-md);
    }
    .talleres-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 5px 14px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.15);
        color: #fef08a;
        border: 1px solid rgba(255, 255, 255, 0.25);
        margin-bottom: 12px;
    }
    .taller-card {
        background: #fff;
        border: 1px solid var(--color-cream-border);
        border-radius: var(--radius-md);
        padding: 24px;
        box-shadow: var(--shadow-sm);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .taller-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
    }
    .taller-header {
        display: flex;
        gap: 16px;
        align-items: center;
        margin-bottom: 16px;
    }
    .taller-avatar {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid var(--color-gold);
        flex-shrink: 0;
    }
    .taller-pieces-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin: 16px 0;
    }
    .taller-thumb {
        width: 100%;
        height: 60px;
        object-fit: cover;
        border-radius: var(--radius-sm);
        border: 1px solid var(--color-cream-border);
    }
</style>
@endpush

@section('content')
<div class="container" style="padding-top: 30px; padding-bottom: 60px;">

    <!-- Hero Banner del Directorio de Talleres -->
    <div class="talleres-hero">
        <span class="talleres-badge">
            <span>🏛️</span> Red Oficial de Comercios & Talleres Acreditados
        </span>
        <h1 style="font-family: var(--font-serif); font-size: 2.3rem; margin: 8px 0 12px; color: #fff;">
            Talleres Artesanales Aliados de Cusco
        </h1>
        <p style="max-width: 680px; margin: 0 auto; font-size: 0.95rem; color: #fde68a; line-height: 1.5;">
            Conoce a los maestros acreditados por el HUB Regional Cusco en San Blas, Calle Marqués, Chinchero y Raqchi. Obras certificadas con Denominación de Origen y 84% de retribución directa.
        </p>
    </div>

    <!-- Tira de Estadísticas del Directorio -->
    <div style="display: flex; justify-content: center; gap: 24px; flex-wrap: wrap; margin-bottom: 36px; text-align: center;">
        <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 12px 24px; box-shadow: var(--shadow-xs);">
            <div style="font-size: 1.4rem; font-weight: 700; color: var(--color-terracotta);">{{ $talleres->count() }}</div>
            <div style="font-size: 0.75rem; color: var(--color-charcoal-muted); text-transform: uppercase;">Talleres Validados HUB</div>
        </div>
        <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 12px 24px; box-shadow: var(--shadow-xs);">
            <div style="font-size: 1.4rem; font-weight: 700; color: #059669;">84%</div>
            <div style="font-size: 0.75rem; color: var(--color-charcoal-muted); text-transform: uppercase;">Comercio Justo Artesanal</div>
        </div>
        <div style="background: #fff; border: 1px solid var(--color-cream-border); border-radius: var(--radius-sm); padding: 12px 24px; box-shadow: var(--shadow-xs);">
            <div style="font-size: 1.4rem; font-weight: 700; color: #2563eb;">100%</div>
            <div style="font-size: 0.75rem; color: var(--color-charcoal-muted); text-transform: uppercase;">Certificados con QR Andino</div>
        </div>
    </div>

    <!-- Rejilla de Talleres Aliados -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px;">
        @forelse($talleres as $taller)
            <div class="taller-card">
                <div>
                    <div class="taller-header">
                        <img src="{{ $taller->foto_perfil ?: 'https://picsum.photos/seed/' . $taller->id . '/200/200' }}" 
                             alt="{{ $taller->nombre }} {{ $taller->apellido }}" 
                             class="taller-avatar"
                             loading="lazy">
                        <div>
                            <span style="font-size: 0.72rem; font-weight: 700; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 2px 8px; border-radius: 999px;">
                                ✓ Taller Validado HUB
                            </span>
                            <h3 style="font-family: var(--font-serif); font-size: 1.2rem; color: var(--color-charcoal-dark); margin: 4px 0 2px;">
                                {{ $taller->nombre }} {{ $taller->apellido }}
                            </h3>
                            <div style="font-size: 0.8rem; color: var(--color-charcoal-muted);">
                                📍 {{ $taller->direccion_arte ?: 'Centro Histórico de Cusco' }}
                            </div>
                            <div style="color: #f59e0b; font-size: 0.82rem; margin-top: 2px;">
                                ★★★★★ <span style="font-weight: 700; color: #b45309;">5.0</span>
                            </div>
                        </div>
                    </div>

                    <p style="font-size: 0.85rem; color: var(--color-charcoal-muted); line-height: 1.5; margin-bottom: 12px;">
                        {{ Str::limit($taller->historia_taller, 140) }}
                    </p>

                    <!-- Muestra de Obras del Taller -->
                    @if($taller->productos->count() > 0)
                        <div style="font-size: 0.75rem; font-weight: 700; color: var(--color-charcoal-dark); margin-bottom: 6px; text-transform: uppercase;">
                            Obras Certificadas en Vitrina ({{ $taller->productos_count }}):
                        </div>
                        <div class="taller-pieces-grid">
                            @foreach($taller->productos as $p)
                                <a href="{{ route('catalogo.show', $p->id) }}" title="{{ $p->nombre_prod }}">
                                    <img src="{{ $p->imagen_url }}" alt="{{ $p->nombre_prod }}" class="taller-thumb" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div style="display: flex; gap: 8px; margin-top: 16px; pt-3; border-top: 1px solid var(--color-cream-border);">
                    <a href="{{ route('catalogo.index', ['artesano_id' => $taller->id]) }}" 
                       class="btn btn-primary btn-sm" 
                       style="flex: 1; text-align: center; justify-content: center;">
                        Ver Obras ({{ $taller->productos_count }}) →
                    </a>
                </div>
            </div>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: #fff; border-radius: var(--radius-md); border: 1px solid var(--color-cream-border);">
                <span style="font-size: 2rem;">🏛️</span>
                <p style="margin-top: 8px; color: var(--color-charcoal-muted);">No hay talleres artesanales registrados en este momento.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
