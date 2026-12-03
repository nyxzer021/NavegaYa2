@extends('layouts.admin')
@section('content')
<x-admin.page-hero eyebrow="Plano de la unidad" :title="$unit->name" :description="$unit->registration_number">
    <x-slot:actions><a href="{{ route('admin.fleet-compliance.index') }}">Volver a la flota</a></x-slot:actions>
</x-admin.page-hero>
@if($unit instanceof \App\Models\Vessel)
    @foreach(\App\Support\VesselLayout::DECKS as $deck => $label)
        @php($layout = \App\Support\VesselLayout::grid($unit, $deck, $unit->seats))
        <section class="mb-4 rounded-xl border bg-white p-5">
            <h2 class="mb-4 font-bold">{{ $label }}</h2>
            <div class="overflow-x-auto">
                @forelse($layout['grid'] as $row)
                    <div class="mb-1 flex gap-1">
                        @foreach($row as $cell)
                            <span class="flex min-h-10 w-16 shrink-0 items-center justify-center rounded bg-slate-50 p-1 text-center text-xs">
                                {{ $cell['seat']?->code ?? (\App\Support\VesselLayout::ELEMENTS[$cell['type']]['label'] ?? '') }}
                            </span>
                        @endforeach
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Sin asientos dibujados.</p>
                @endforelse
            </div>
            @foreach($unit->seats->where('deck', $deck)->whereIn('space_type', ['hammock','cabin_bed']) as $place)
                <p class="mt-2 text-sm">{{ $place->space_type === 'hammock' ? 'Hamaca' : 'Camarote' }} {{ $place->code }}
                    @if($place->space_type === 'cabin_bed') · {{ \App\Support\SpanishCount::phrase($place->bed_count, 'cama', 'camas') }} @endif
                </p>
            @endforeach
        </section>
    @endforeach
@else
@forelse($unit->seats->groupBy(fn ($seat) => $seat->cabin ?: 'Principal') as $deck => $places)
    <section class="mb-4 overflow-x-auto rounded-xl border bg-white p-5">
        <h2 class="mb-4 font-bold">Cabina {{ ucfirst($deck) }}</h2>
        @foreach($places->sortBy('row_position')->groupBy('row_position') as $row)
            <div class="mb-2 grid gap-2" style="grid-auto-columns: minmax(5rem, 1fr); grid-auto-flow: column">
                @foreach($row->sortBy('column_position') as $place)
                    <span class="rounded border p-2 text-center text-xs" style="grid-column: {{ max(1, (int) $place->column_position) }}">
                        Asiento {{ $place->code }}
                    </span>
                @endforeach
            </div>
        @endforeach
    </section>
@empty
    <p>La empresa aún no ha registrado el plano.</p>
@endforelse
@endif
@endsection
