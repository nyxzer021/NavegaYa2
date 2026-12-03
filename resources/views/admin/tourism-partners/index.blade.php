@extends('layouts.admin')
@section('content')
<x-admin.page-hero eyebrow="Marketplace" title="Negocios anunciantes" description="Revisa las páginas que los negocios envían para aparecer en la guía." />
@include('admin.partials.marketplace-tabs')
<div class="grid gap-4 lg:grid-cols-2">
@forelse($partners as $listing)
    @php
        $subscriptions = $listing->organization?->subscriptions?->sortByDesc('id');
        $plan = $subscriptions?->firstWhere('status', 'active') ?? $subscriptions?->first();
        $cover = \App\Support\StoredFiles::publicUrl($listing->banner_path ?: $listing->images->firstWhere('is_cover', true)?->path ?: $listing->images->first()?->path);
    @endphp
    <article class="overflow-hidden rounded-2xl border bg-white">
        @if($cover)<img src="{{ $cover }}" alt="Portada de {{ $listing->name }}" class="h-40 w-full object-cover">@else<div class="bg-slate-100 p-5 text-sm text-slate-600">Sin foto de portada</div>@endif
        <div class="space-y-3 p-5">
            <h2 class="font-black">{{ $listing->name }}</h2>
            <p>{{ $listing->businessCategory?->name ?: $listing->category }} · {{ $listing->city?->name ?: 'Sin ciudad' }}</p>
            <p class="text-sm">Plan: {{ $plan?->plan?->name ?: 'Sin plan registrado' }} · Vencimiento: {{ $plan?->ends_on?->format('d/m/Y') ?: 'Sin fecha' }}</p>
            <p class="text-sm font-bold">{{ ['pending_review'=>'Por revisar','published'=>'Publicado','observed'=>'Observado','rejected'=>'Rechazado','suspended'=>'Suspendido'][$status] }}</p>
            @if($listing->moderation_notes)<p class="text-sm">{{ $listing->moderation_notes }}</p>@endif
            <a class="inline-block font-bold text-emerald-800 underline" target="_blank" rel="noopener" href="{{ route('guide.show',$listing) }}">Ver su página ↗</a>
            <form method="POST" action="{{ route('admin.tourism-partners.moderate',$listing) }}" class="space-y-2">
                @csrf @method('PATCH')
                <label class="block text-sm">Nota para el negocio<textarea required maxlength="1500" name="moderation_notes" class="mt-1 block w-full rounded-lg border-slate-300"></textarea></label>
                <div class="flex flex-wrap gap-2">
                @foreach(['publish'=>'Aprobar','observe'=>'Observar','reject'=>'Rechazar','suspend'=>'Suspender'] as $value=>$label)
                    <button name="decision" value="{{ $value }}" @if($value==='publish') formnovalidate @endif class="rounded-lg border px-3 py-2 text-sm font-bold {{ $value==='publish'?'bg-emerald-800 text-white':'bg-white' }}">{{ $label }}</button>
                @endforeach
                </div>
            </form>
        </div>
    </article>
@empty<p class="rounded-xl border bg-white p-5">No hay negocios en esta pestaña.</p>@endforelse
</div>
{{ $partners->links() }}
@endsection
