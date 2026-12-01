{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
@php
    $baseUrl = rtrim(config('app.url'), '/');
    if (!$baseUrl || str_contains($baseUrl, 'localhost')) {
        $baseUrl = 'https://artesano.angelpaka.com';
    }
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <!-- Página de Inicio (Home) -->
    <url>
        <loc>{{ $baseUrl }}</loc>
        <lastmod>{{ now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

    <!-- Catálogo General de Obras y Regalos Artesanales -->
    <url>
        <loc>{{ $baseUrl }}/catalogo</loc>
        <lastmod>{{ now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    <!-- Personalizador de Regalo Andino (LovitGo Flow) -->
    <url>
        <loc>{{ $baseUrl }}/personalizar</loc>
        <lastmod>{{ now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
    </url>

    <!-- Directorio Oficial de Talleres y Maestros Artesanos -->
    <url>
        <loc>{{ $baseUrl }}/talleres</loc>
        <lastmod>{{ now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
    </url>

    <!-- Rastreador de Pedidos en Vivo con Radar GPS -->
    <url>
        <loc>{{ $baseUrl }}/seguimiento</loc>
        <lastmod>{{ now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>

    <!-- Obras Artesanales Individuales y Certificadas -->
    @foreach($productos as $prod)
        <url>
            <loc>{{ $baseUrl }}/catalogo/{{ $prod->id }}</loc>
            <lastmod>{{ $prod->updated_at ? $prod->updated_at->tz('UTC')->toAtomString() : now()->tz('UTC')->toAtomString() }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
            @if($prod->imagen_url)
                <image:image>
                    <image:loc>{{ str_starts_with($prod->imagen_url, 'http') ? $prod->imagen_url : $baseUrl . '/' . ltrim($prod->imagen_url, '/') }}</image:loc>
                    <image:title>{{ $prod->nombre_prod }}</image:title>
                    <image:caption>{{ $prod->descripcion ?? $prod->nombre_prod }}</image:caption>
                </image:image>
            @endif
        </url>
    @endforeach
</urlset>
