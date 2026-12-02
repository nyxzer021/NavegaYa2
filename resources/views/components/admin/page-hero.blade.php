@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])
{{-- Cabecera única de las pantallas del superadministrador: franja verde, mismo tamaño y tipografía en todas. --}}
<header {{ $attributes->class(['ny-admin-hero']) }}>
    <div class="ny-admin-hero-copy">
        @if($eyebrow)<p class="ny-admin-hero-eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="ny-admin-hero-title">{{ $title }}</h1>
        @if($description)<p class="ny-admin-hero-text">{{ $description }}</p>@endif
    </div>
    @if(isset($actions) && trim((string) $actions) !== '')
        <div class="ny-admin-hero-actions">{{ $actions }}</div>
    @endif
</header>
