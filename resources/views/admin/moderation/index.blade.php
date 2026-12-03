@extends('layouts.admin')
@section('title','Moderación · NavegaYA')
@section('content')
<x-admin.page-hero eyebrow="Contenido y moderación" title="Moderación" description="Revisa las opiniones, fotos y reportes antes de mostrarlos al público.">
    <x-slot:actions><a class="rounded-lg bg-amber-400 px-4 py-2 font-bold text-slate-950" href="{{ route('admin.moderation.index',['tab'=>'words']) }}">Filtro de palabras</a></x-slot:actions>
</x-admin.page-hero>
<nav class="my-4 flex flex-wrap gap-2">
@foreach(['queue'=>'Contenido','blocked'=>'Usuarios bloqueados','words'=>'Filtro de palabras'] as $key=>$label)
    <a class="rounded-lg border px-4 py-2 font-bold {{ $tab===$key?'bg-emerald-900 text-white':'bg-white' }}" href="{{ route('admin.moderation.index',['tab'=>$key]) }}">{{ $label }}</a>
@endforeach
</nav>
@if(session('success'))<p role="status" class="mb-4 rounded-xl bg-emerald-50 p-4">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert" class="mb-4 rounded-xl bg-rose-50 p-4">{{ $errors->first() }}</p>@endif
@if($tab==='words')
<form method="POST" action="{{ route('admin.moderation.words') }}" class="space-y-3 rounded-xl border bg-white p-5">
    @csrf @method('PUT')<label class="block font-bold">Palabras para revisar<textarea class="mt-2 block w-full rounded-lg" rows="8" name="words">{{ old('words',$words) }}</textarea></label>
    <p>Escribe una palabra o frase por línea. Las coincidencias aparecen primero en la lista.</p>
    <button class="rounded-lg bg-emerald-800 px-4 py-2 text-white">Guardar palabras</button>
</form>
@elseif($tab==='blocked')
@forelse($blocks as $block)
<article class="mb-3 space-y-2 rounded-xl border bg-white p-5">
    <h2 class="font-bold">{{ $block->user?->name }} · {{ $block->user?->email }}</h2>
    <p>{{ $block->reason }}</p><p>Desde {{ $block->created_at->format('d/m/Y H:i') }} · {{ $block->ends_at ? 'Hasta '.$block->ends_at->format('d/m/Y H:i') : 'Permanente' }}</p>
    <p>Bloqueado por {{ $block->moderator?->name ?: 'Sin registro' }}</p>
    <p class="whitespace-pre-line">{{ $block->content_summary ?: 'Bloqueo anterior, sin contenido asociado.' }}</p>
    <form method="POST" action="{{ route('admin.moderation.revoke',$block) }}">@csrf @method('PATCH')<button class="rounded-lg border px-3 py-2">Desbloquear</button></form>
</article>
@empty<p class="rounded-xl border bg-white p-5">No hay usuarios bloqueados.</p>@endforelse
{{ $blocks->links() }}
@else
<form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
    <label>Tipo<select name="type" class="block rounded-lg"><option value="">Todos</option>@foreach(\App\Support\ModerationQueue::TYPES as $key=>$label)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Estado<select name="status" class="block rounded-lg">@foreach(['pending'=>'Pendiente','published'=>'Publicado','hidden'=>'Oculto'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach</select></label>
    <button class="rounded-lg bg-emerald-800 px-4 py-2 text-white">Filtrar</button>
</form>
@forelse($cards as $card)
<article class="mb-4 space-y-3 rounded-2xl border bg-white p-5">
    @if($card['flagged'])<strong class="inline-block rounded-lg bg-rose-100 px-3 py-1 text-rose-800">Posible contenido ofensivo</strong>@endif
    <h2 class="font-bold">{{ \App\Support\ModerationQueue::TYPES[$card['type']] }} · {{ $card['where'] ?: 'Sin ubicación' }}</h2>
    <p class="text-sm">{{ $card['author']?->name ?: 'Autor sin registrar' }} · {{ $card['author']?->email }} · {{ $card['date']?->format('d/m/Y H:i') }}</p>
    @if($card['rating'])<p>{{ $card['rating'] }} de 5 estrellas</p>@endif
    <p class="whitespace-pre-line break-words">{{ $card['text'] }}</p>
    @foreach($card['images'] as $src)<a href="{{ $src }}" target="_blank" rel="noopener"><img class="max-h-72 max-w-full object-contain" src="{{ $src }}" alt="Foto enviada para revisión"></a>@endforeach
    @if($card['url'])<a class="inline-block font-semibold text-emerald-800 underline" href="{{ $card['url'] }}" target="_blank" rel="noopener">Ver página pública</a>@endif
    <form method="POST" action="{{ route('admin.moderation.decide',[$card['type'],$card['id']]) }}" class="space-y-3 border-t pt-3">
        @csrf @method('PATCH')
        <div class="flex flex-wrap gap-3">
        <label>Motivo<select name="reason" class="block rounded-lg"><option value="">Elige un motivo</option>@foreach(\App\Support\ModerationQueue::REASONS as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
        <label>Nota si eliges «Otro»<input name="note" maxlength="350" class="block rounded-lg"></label>
        @if($card['blockable'])<label>Duración del bloqueo<select name="duration" class="block rounded-lg"><option value="7">7 días</option><option value="30">30 días</option><option value="permanent">Permanente</option></select></label>@endif
        </div>
        <div class="flex flex-wrap gap-2">
        <button name="action" value="publish" class="rounded-lg bg-emerald-800 px-4 py-2 text-white"><x-ui.icon name="check" class="inline h-4 w-4"/> Publicar</button>
        <button name="action" value="hide" class="rounded-lg border px-4 py-2">Ocultar</button>
        @if($card['blockable'])<button name="action" value="block" class="rounded-lg border border-rose-300 px-4 py-2 text-rose-800" onclick="return confirm('¿Ocultar este contenido y bloquear a su autor?')">Ocultar y bloquear al autor</button>@endif
        </div>
    </form>
</article>
@empty<p class="rounded-xl border bg-white p-5">No hay contenidos con estos filtros.</p>@endforelse
{{ $cards->links() }}
@endif
@endsection
