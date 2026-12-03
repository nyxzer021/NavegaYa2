@extends('layouts.admin')
@section('content')
<x-admin.page-hero eyebrow="Marketplace" title="Categorías de negocios" description="Elige las categorías que los negocios pueden usar en su página.">
    <x-slot:actions><a class="rounded-lg bg-amber-400 px-4 py-2 font-bold text-slate-900" href="{{ route('admin.business-categories.index',['nueva'=>1]) }}">+ Agregar categoría</a></x-slot:actions>
</x-admin.page-hero>
@if(session('success'))<p class="mb-3 rounded-lg bg-emerald-50 p-3">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert" class="mb-3 rounded-lg bg-rose-50 p-3">{{ $errors->first() }}</p>@endif
<div class="divide-y rounded-xl border bg-white">
@foreach($categories as $category)
    <article class="flex flex-wrap items-center gap-3 p-4">
        <x-ui.icon :name="$category->iconName()" class="h-7 w-7 text-emerald-800"/>
        <div class="min-w-0 flex-1"><h2 class="font-bold">{{ $category->name }}</h2><p class="text-sm">{{ $types[$category->listing_type] ?? '' }} · {{ $category->is_active ? 'Activa' : 'Inactiva' }}</p></div>
        <a class="rounded-lg border px-3 py-2" href="{{ request()->fullUrlWithQuery(['editar'=>$category->id]) }}">Editar</a>
        @unless($category->listings_count)<form method="POST" action="{{ route('admin.business-categories.destroy',$category) }}" onsubmit="return confirm('¿Eliminar esta categoría?')">@csrf @method('DELETE')<button class="text-rose-800">Eliminar</button></form>@endunless
    </article>
@endforeach
</div>
{{ $categories->links() }}
@if($editing || request('nueva'))
<dialog id="category-panel" aria-label="Categoría de negocio" class="ml-auto mr-0 h-full max-h-full w-full max-w-md overflow-auto p-6 backdrop:bg-black/40">
    <h2 class="text-xl font-black">{{ $editing ? 'Editar categoría' : 'Agregar categoría' }}</h2>
    @if($errors->any())<p role="alert" class="mt-3 text-rose-800">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ $editing ? route('admin.business-categories.update',$editing) : route('admin.business-categories.store') }}" class="mt-5 space-y-4">
        @csrf @if($editing) @method('PATCH') @endif
        <label class="block">Nombre<input name="name" required maxlength="100" value="{{ old('name',$editing?->name) }}" class="block w-full rounded-lg"></label>
        <label class="block">Tipo de negocio<select name="listing_type" class="block w-full rounded-lg">@foreach($types as $key=>$label)<option value="{{ $key }}" @selected(old('listing_type',$editing?->listing_type)===$key)>{{ $label }}</option>@endforeach</select></label>
        <div x-data="{ open:false, chosen:@js(old('icon',$editing?->iconName() ?? 'store')) }">
            <input type="hidden" name="icon" :value="chosen">
            <button type="button" @click="open=!open" :aria-expanded="open" class="flex items-center gap-2 rounded-lg border p-2">Ícono
                @foreach(\App\Models\BusinessCategory::ICONS as $key=>$label)<span x-cloak x-show="chosen==='{{ $key }}'" class="inline-flex items-center gap-1"><x-ui.icon :name="$key" class="h-5 w-5"/> {{ $label }}</span>@endforeach
            </button>
            <div x-cloak x-show="open" class="mt-2 grid grid-cols-3 gap-2">
                @foreach(\App\Models\BusinessCategory::ICONS as $key=>$label)<button type="button" @click="chosen='{{ $key }}';open=false" class="grid justify-items-center rounded-lg border p-2 text-xs"><x-ui.icon :name="$key" class="h-6 w-6"/>{{ $label }}</button>@endforeach
            </div>
        </div>
        <label class="block">Descripción<textarea name="description" class="block w-full rounded-lg">{{ old('description',$editing?->description) }}</textarea></label>
        <label class="block">Orden<input type="number" name="sort_order" min="1" max="999" required value="{{ old('sort_order',$editing?->sort_order ?? 10) }}" class="block w-full rounded-lg"></label>
        <label class="block"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$editing?->is_active ?? true))> Activa</label>
        <button class="rounded-lg bg-emerald-800 px-4 py-2 font-bold text-white">Guardar categoría</button>
        <a class="ml-2 underline" href="{{ route('admin.business-categories.index') }}">Cancelar</a>
    </form>
</dialog>
<script>const panel = document.getElementById('category-panel'); panel.showModal(); panel.addEventListener('close', () => location.href = @js(route('admin.business-categories.index')));</script>
@endif
@endsection
