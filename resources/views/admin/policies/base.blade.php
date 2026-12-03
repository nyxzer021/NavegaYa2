@extends('layouts.admin')
@section('title','Políticas · NavegaYA')
@section('content')
<div class="space-y-4">
    <x-admin.page-hero class="!mb-0" eyebrow="Contenido y moderación" title="Políticas" description="Reglas generales del sitio que aplican a todas las empresas. Cada cambio se guarda como una versión nueva."><x-slot:actions><a class="rounded-lg bg-amber-400 px-4 py-2 font-bold text-slate-900" href="#empresas">Políticas de empresas</a></x-slot:actions></x-admin.page-hero>
    @if(session('success'))<p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">{{ session('success') }}</p>@endif
    <h2 class="text-lg font-bold">Reglas generales</h2>
    <form method="POST" action="{{ route('admin.base-policies.update') }}" class="space-y-3 rounded-2xl border bg-white p-4">
        @csrf
        <label class="block text-sm font-semibold">Resumen<input name="summary" value="{{ old('summary', $current?->summary) }}" class="mt-1 w-full rounded-lg border-slate-200"></label>
        <label class="block text-sm font-semibold">Texto<textarea name="body_html" rows="12" required class="mt-1 w-full rounded-lg border-slate-200">{{ old('body_html', $current?->body_html) }}</textarea></label>
        <label class="block text-sm font-semibold">Motivo del cambio<input name="reason" required minlength="5" class="mt-1 w-full rounded-lg border-slate-200"></label>
        <button class="rounded-xl bg-emerald-900 px-4 py-3 text-sm font-bold text-white">Publicar versión</button>
    </form>
    <h2 class="text-lg font-bold">Historial de versiones</h2>
    <ul class="space-y-2 text-sm">
        @foreach($versions as $version)
            <li class="rounded-xl border bg-white p-3">Versión {{ $version->version }}@if($version->published_at) · {{ $version->published_at->format('d/m/Y H:i') }}@endif @if($version->reason) · {{ $version->reason }}@endif<details><summary>Ver texto</summary><div class="whitespace-pre-wrap">{{ strip_tags($version->body_html) }}</div></details></li>
        @endforeach
    </ul>
    <section id="empresas" class="space-y-3"><h2 class="text-lg font-bold">Políticas de empresas</h2>
        @foreach($companies as $company)
            <article class="rounded-xl border bg-white p-4"><h3 class="font-bold">{{ $company->commercial_name ?: $company->legal_name }}</h3>
                <details><summary class="cursor-pointer py-2 font-semibold text-emerald-800">Ver política</summary>
                    @forelse($company->travelPolicyDocument?->versions?->sortByDesc('version') ?? [] as $version)
                        <h4 class="mt-3 font-bold">Versión {{ $version->version }} · {{ $version->published_at?->format('d/m/Y') }}</h4>
                        <div class="whitespace-pre-wrap">{{ strip_tags($version->body_html) }}</div>
                    @empty<p>Esta empresa aún no publicó su política.</p>@endforelse
                </details>
            </article>
        @endforeach
    </section>
</div>
@endsection
