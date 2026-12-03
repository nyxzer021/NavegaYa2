@extends('layouts.admin')
@section('content')
<div class="space-y-4">
<x-admin.page-hero class="!mb-0" eyebrow="Supervisión publicitaria" title="Carrusel y campañas" description="Revisa las campañas que los negocios quieren publicar.">
    <x-slot:actions><a href="{{ route('admin.advertising-subscriptions.index') }}" class="inline-flex h-10 items-center rounded-xl bg-white px-4 text-xs font-black text-emerald-950">Planes</a><a href="{{ route('home') }}#publicidad" target="_blank" class="inline-flex h-10 items-center rounded-xl bg-amber-400 px-4 text-xs font-black text-emerald-950 hover:bg-amber-300">Ver portada pública ↗</a></x-slot:actions>
</x-admin.page-hero>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3"><div><h2 class="text-sm font-black text-slate-950">Vista previa del carrusel principal</h2><p class="text-[10px] text-slate-500">En cada visita se muestran hasta 6 campañas con menor exposición para repartir visibilidad entre todas las empresas.</p></div><span class="rounded-full bg-fuchsia-50 px-3 py-1 text-[9px] font-black text-fuchsia-700">{{ $carouselAds->count() }} portadas activas</span></header>
    <div class="flex snap-x gap-3 overflow-x-auto p-4">
        @forelse($carouselAds as $ad)
        <article class="relative h-44 min-w-[280px] snap-start overflow-hidden rounded-xl bg-emerald-950 sm:min-w-[360px]">
            @if($ad->creative_url)<img data-lightbox="carrusel" src="{{ $ad->creative_url }}" class="absolute inset-0 h-full w-full object-cover" alt="Portada de {{ $ad->business_name }}">@endif
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/45 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-4 text-white"><span class="rounded-full bg-amber-400 px-2 py-1 text-[8px] font-black text-slate-950">PATROCINADO</span><h3 class="mt-2 text-sm font-black">{{ $ad->title ?: $ad->business_name }}</h3><p class="mt-1 text-[9px] text-white/70">{{ $ad->business_name }} · {{ number_format($ad->views) }} vistas</p></div>
        </article>
        @empty
        <div class="w-full rounded-xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">Aún no hay campañas activas asignadas al carrusel principal.</div>
        @endforelse
    </div>
</section>

@include('admin.partials.marketplace-tabs')
<form method="GET" class="mb-4 flex flex-wrap gap-2"><input type="hidden" name="status" value="{{ $status }}"><label>Buscar negocio<input class="ml-2 rounded-lg" name="search" value="{{ request('search') }}"></label><button class="rounded-lg border bg-white px-4">Buscar</button></form>
<div class="grid gap-4 lg:grid-cols-2">
@forelse($ads as $ad)
    <article class="rounded-2xl border bg-white p-4">
        @if($ad->creative_url)<img src="{{ $ad->creative_url }}" alt="Portada de {{ $ad->business_name }}" class="mb-3 h-36 w-full rounded-lg object-cover">@endif
        <h2 class="font-bold">{{ $ad->title ?: $ad->business_name }}</h2><p>{{ $ad->business_name }} · {{ $ad->city_destination }}</p>
        <p class="my-2 text-sm">{{ $ad->description }}</p>
        <p class="text-xs">Inicio: {{ $ad->starts_on?->format('d/m/Y') ?: 'Por definir' }} · Fin: {{ $ad->ends_on?->format('d/m/Y') ?: 'Sin fecha' }}</p>
        @if($status==='rejected')<p class="mt-2 text-rose-800">{{ $ad->admin_notes }}</p>@endif
        @foreach(['lead_pending'=>['approve'=>'Aprobar','reject'=>'Rechazar'],'active'=>['pause'=>'Pausar'],'paused'=>['resume'=>'Reactivar']][$status] ?? [] as $action=>$label)
            <form method="POST" action="{{ route('admin.advertisements.'.$action,$ad) }}" class="mt-3 flex flex-wrap items-end gap-2">
                @csrf @method('PATCH')
                @if($action==='reject')<label class="text-sm">Motivo del rechazo<textarea name="reason" required maxlength="1500" class="block w-full rounded-lg"></textarea></label>@endif
                <button class="rounded-lg border bg-white px-4 py-2 font-bold text-emerald-900">{{ $label }}</button>
            </form>
        @endforeach
    </article>
@empty<p class="rounded-xl border bg-white p-4">No hay campañas en esta pestaña.</p>@endforelse
</div>
{{ $ads->links() }}
</div>
@endsection
