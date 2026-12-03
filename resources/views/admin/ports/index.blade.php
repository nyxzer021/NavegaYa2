<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-[#12372d]">Puertos de embarque</h2>
    </x-slot>

    <div class="mx-auto max-w-6xl">
        <x-admin.page-hero class="!mb-5" eyebrow="Catálogo operativo" title="Puertos y aeródromos" description="Terminales donde las empresas pueden iniciar o terminar sus viajes."><x-slot:actions><a class="rounded-xl bg-amber-400 px-4 py-2 font-bold text-slate-900" href="{{ route('admin.ports.create') }}">+ Agregar puerto</a></x-slot:actions></x-admin.page-hero>
        @if (session('success'))
            <div class="mb-5 rounded-xl bg-emerald-50 px-5 py-4 font-semibold text-emerald-800"> {{ session('success') }}</div>
        @endif

        @if (session('warning'))
            <div class="mb-5 rounded-xl bg-amber-50 px-5 py-4 font-semibold text-amber-950">{{ session('warning') }}</div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-xl bg-rose-50 px-5 py-4 font-semibold text-rose-800">{{ session('error') }}</div>
        @endif

        @if ($repeatedPortLabels->isNotEmpty())
            <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-semibold text-amber-950">Hay terminales con el mismo nombre. En las listas se distinguen así: {{ $repeatedPortLabels->join('; ') }}.</div>
        @endif


        @if(request('nuevo') || isset($port))
        <dialog id="terminal-panel" aria-label="Datos del puerto" class="m-0 ml-auto h-full max-h-full w-full max-w-3xl overflow-auto bg-white p-4 backdrop:bg-black/40">
            @include('admin.ports.edit')
        </dialog>
        <script>const panel = document.getElementById('terminal-panel'); panel.showModal(); panel.addEventListener('close', () => location.href = @js(route('admin.ports.index')));</script>
        @endif
        <form method="GET" action="{{ route('admin.ports.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <label>Buscar<input class="block rounded-lg" name="search" value="{{ request('search') }}"></label>
            <label>Ciudad<select class="block rounded-lg" name="city"><option value="">Todas</option>@foreach($cities as $city)<option @selected(request('city') === $city)>{{ $city }}</option>@endforeach</select></label>
            <label>Tipo<select class="block rounded-lg" name="modality"><option value="">Todos</option><option value="fluvial" @selected(request('modality')==='fluvial')>Puerto</option><option value="aereo" @selected(request('modality')==='aereo')>Aeródromo</option></select></label>
            <button class="rounded-lg bg-emerald-900 px-4 py-2 text-white">Buscar</button>
        </form>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Terminal</th><th class="px-4 py-4">Tipo</th><th class="px-4 py-4">Ciudad / provincia</th><th class="px-4 py-4">Río o pista</th><th class="px-4 py-4">Empresas</th><th class="px-6 py-4">Estado</th><th class="px-6 py-4"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ports as $port)
                            @php($portInUse = ($port->origin_master_routes_count + $port->destination_master_routes_count + $port->origin_routes_count + $port->destination_routes_count + $port->base_vessels_count + $port->base_organizations_count + $port->organization_sites_count) > 0)
                            @if($loop->first || $ports[$loop->index - 1]->modality !== $port->modality)<tr class="bg-slate-100/80"><td colspan="7" class="px-6 py-3 text-xs font-black uppercase tracking-[.14em] text-slate-700">{{ $port->modality === 'aereo' ? ' Aeródromos y terminales aéreas' : ' Puertos, muelles y embarcaderos fluviales' }}</td></tr>@endif
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 font-bold text-slate-800">{{ $port->name }}</td>
                                <td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $port->modality==='aereo'?'bg-violet-50 text-violet-700':'bg-sky-50 text-sky-700' }}">{{ $port->modality==='aereo'?' Aéreo':' Fluvial' }}</span></td>
                                <td class="px-4 py-4 text-slate-700">{{ $port->placeName() }}<br><span class="text-[10px] text-slate-400">{{ $port->province->name ?? 'Loreto' }} · {{ $port->region }}</span></td>
                                <td class="px-4 py-4 text-slate-700">{{ $port->river ?: 'No registrado' }}</td>
                                <td class="px-4 py-4 font-bold text-slate-800">{{ $port->base_organizations_count }}</td>
                                <td class="px-6 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $port->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $port->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('admin.ports.edit', $port) }}" class="font-bold text-[#146e60]">Editar</a>
                                    @if($portInUse)<button type="button" disabled title="Primero elimina o reasigna sus tramos, rutas y embarcaciones" class="ml-3 cursor-not-allowed font-bold text-slate-300">Eliminar</button>@else<form method="POST" action="{{ route('admin.ports.destroy', $port) }}" class="ml-3 inline" onsubmit="return confirm('¿Eliminar este puerto? Esta acción no se puede deshacer.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-bold text-rose-700">Eliminar</button>
                                    </form>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No se encontraron puertos ni aeródromos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
