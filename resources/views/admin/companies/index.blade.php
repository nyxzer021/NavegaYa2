@extends('layouts.admin')

@section('title', 'Empresas y Afiliaciones · NavegaYA')
@section('content')
@php
    $activeTab = in_array(request('tab'), ['solicitudes', 'rendimiento', 'flota', 'comisiones'], true) ? request('tab') : 'solicitudes';
@endphp
<x-admin.module-workspace
    header-tone="green"
    eyebrow="Gobernanza comercial"
    title="Red de empresas transportistas"
    description="Revisa afiliaciones, supervisa operadores habilitados y administra sus condiciones comerciales."
>
    <x-slot:actions>
        <a href="{{ route('admin.companies.create') }}" class="inline-flex h-10 items-center rounded-xl bg-amber-400 px-4 text-xs font-black text-slate-950 transition hover:bg-amber-300">＋ Registrar empresa</a>
        <a href="{{ route('admin.master-routes.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800"> Catálogo de rutas</a>
    </x-slot:actions>

    <x-slot:metrics>
        @php
            $kpis = [
                ['Solicitudes de afiliación', $pendingAffiliations->count(), 'Empresas pendientes de validación', 'bell', 'text-amber-600', 'sun'],
                ['Empresas registradas', $companies->total(), 'Directorio administrativo', 'store', 'text-slate-950', 'leaf'],
                ['Flota por validar', $pendingVesselReviews->count(), 'Unidades pendientes de habilitación', 'fleet', 'text-emerald-700', 'river'],
                ['Acuerdos configurados', (int) $commissionSummary->sum('operators_count'), 'Operadores con comisión vigente', 'scale', 'text-violet-700', 'violet'],
            ];
        @endphp
        @foreach($kpis as $kpi)
            <article class="min-h-32 border-b border-r border-slate-200 p-4 xl:border-b-0"><div class="flex items-start justify-between gap-3"><span class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $kpi[0] }}</span><span class="ny-icon-chip is-{{ $kpi[5] }}"><x-ui.icon :name="$kpi[3]" class="h-4 w-4" /></span></div><p class="mt-3 text-2xl font-black {{ $kpi[4] }}">{{ $kpi[1] }}</p><span class="text-[10px] font-semibold text-slate-400">{{ $kpi[2] }}</span></article>
        @endforeach
    </x-slot:metrics>

    <x-slot:navigation>
        <a href="{{ route('admin.companies.index', ['tab' => 'solicitudes']) }}" class="whitespace-nowrap rounded-lg px-4 py-2.5 text-xs font-black transition {{ $activeTab === 'solicitudes' ? 'bg-white text-[#062c21] shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">Solicitudes <span class="ml-1 rounded-full bg-amber-400 px-2 py-0.5 text-[9px] text-slate-950">{{ $pendingAffiliations->count() }}</span></a>
        <a href="{{ route('admin.companies.index', ['tab' => 'rendimiento']) }}" class="whitespace-nowrap rounded-lg px-4 py-2.5 text-xs font-black transition {{ $activeTab === 'rendimiento' ? 'bg-white text-[#062c21] shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">Empresas afiliadas</a>
        <a href="{{ route('admin.companies.index', ['tab' => 'flota']) }}" class="whitespace-nowrap rounded-lg px-4 py-2.5 text-xs font-black transition {{ $activeTab === 'flota' ? 'bg-white text-[#062c21] shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">Flota por validar <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] text-emerald-800">{{ $pendingVesselReviews->count() }}</span></a>
        <a href="{{ route('admin.companies.index', ['tab' => 'comisiones']) }}" class="whitespace-nowrap rounded-lg px-4 py-2.5 text-xs font-black transition {{ $activeTab === 'comisiones' ? 'bg-white text-[#062c21] shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">Acuerdos y comisiones</a>
    </x-slot:navigation>

    @if(session('success'))<div class="m-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800"> {{ session('success') }}</div>@endif

    @if($activeTab === 'solicitudes')
    <section class="min-h-[360px]">
        <header class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center"><div><p class="text-[10px] font-black uppercase tracking-wider text-amber-600">Bandeja comercial</p><h3 class="text-lg font-black text-slate-950">Solicitudes pendientes de validación</h3><p class="text-xs text-slate-500">Revisa identidad, RUC y responsable antes de habilitar ventas.</p></div><span class="w-fit rounded-full bg-amber-50 px-3 py-1 text-[10px] font-black text-amber-700">{{ $pendingAffiliations->count() }} por revisar</span></header>
        <div class="overflow-x-auto"><table class="w-full min-w-[900px] text-left text-xs"><thead class="bg-slate-50 text-[9px] font-black uppercase tracking-wider text-slate-400"><tr><th class="p-4">Empresa solicitante</th><th class="p-4">Representante y acceso</th><th class="p-4">Modalidad</th><th class="p-4">Verificación</th><th class="p-4">Fecha</th><th class="p-4 text-right">Acciones</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($pendingAffiliations as $company)
            @php($admin = $company->users->first(fn ($user) => $user->roles->contains('code', 'company_admin')))
            <tr class="hover:bg-amber-50/30">
                <td class="p-4"><strong class="block text-sm text-slate-900">{{ $company->commercial_name ?: $company->legal_name }}</strong><span class="text-[10px] text-slate-400">{{ $company->legal_name }} · RUC {{ $company->ruc }}</span></td>
                <td class="p-4"><strong class="block text-slate-700">{{ $company->contact_name ?: ($admin->name ?? 'Sin representante') }}</strong><span class="text-[10px] text-slate-400">{{ $admin->email ?? $company->email ?? 'Correo pendiente' }} · {{ $company->phone ?? 'Sin teléfono' }}</span></td>
                <td class="p-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold">{{ match($company->modality){'aereo'=>' Aéreo','mixto'=>' Mixto',default=>' Fluvial'} }}</span></td>
                <td class="p-4"><span class="inline-flex rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700">● RUC por validar</span></td>
                <td class="p-4 text-slate-500">{{ $company->created_at?->format('d/m/Y') ?? '—' }}</td>
                <td class="p-4 text-right"><a href="{{ route('admin.companies.edit', $company) }}" class="inline-flex rounded-lg bg-[#062c21] px-3 py-2 text-[10px] font-black text-white">Revisar expediente →</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-12 text-center"><span class="text-2xl"></span><strong class="mt-2 block text-slate-700">Bandeja al día</strong><span class="text-xs text-slate-400">No hay solicitudes pendientes de validación.</span></td></tr>
        @endforelse
        </tbody></table></div>
    </section>
@endif

@if($activeTab === 'flota')
    <section class="min-h-[360px] p-5">
        <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><p class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Control documental y operativo</p><h3 class="text-lg font-black text-slate-950">Unidades pendientes de habilitación</h3><p class="text-xs text-slate-500">Valida matrícula, capacidad, plano y documentos antes de habilitar una unidad.</p></div><a href="{{ route('admin.fleet-compliance.index') }}" class="rounded-xl bg-[#062c21] px-4 py-2.5 text-xs font-black text-white">Abrir revisión completa →</a></header>
        <div class="mt-5 grid gap-3 lg:grid-cols-2">@forelse($pendingVesselReviews as $vessel)<a href="{{ route('admin.fleet-compliance.index') }}" class="rounded-xl border border-amber-200 bg-white p-4 transition hover:bg-amber-50"><div class="flex justify-between gap-3"><div><strong class="text-sm text-slate-900">{{ $vessel->name }}</strong><p class="text-[10px] text-slate-500">{{ $vessel->organization->commercial_name ?: $vessel->organization->legal_name }} · Matrícula {{ $vessel->registration_number }}</p></div><span class="h-fit rounded-full bg-amber-100 px-2 py-1 text-[9px] font-black text-amber-800">EN REVISIÓN</span></div><p class="mt-2 text-[10px] text-slate-500">{{ \App\Support\FleetPlan::drawn($vessel) }}/{{ $vessel->seat_capacity }} plazas · enviada {{ $vessel->submitted_for_review_at?->format('d/m/Y H:i') }}</p></a>@empty<div class="rounded-2xl border border-dashed border-slate-200 p-12 text-center text-slate-400 lg:col-span-2"><span class="text-2xl"></span><strong class="mt-2 block text-slate-700">Flota al día</strong><span class="text-xs">No hay unidades pendientes de validación.</span></div>@endforelse</div>
    </section>
@endif

@if($activeTab === 'rendimiento')
    <section class="min-h-[360px]">
        <form method="GET" action="{{ route('admin.companies.index') }}" class="flex flex-wrap gap-3 border-b border-slate-200 p-4 lg:px-6">
            <input type="hidden" name="tab" value="rendimiento"><input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar empresa o RUC" class="h-10 min-w-64 flex-1 rounded-xl border-slate-200 bg-slate-50 text-xs">
            <select name="status" class="h-10 rounded-xl border-slate-200 bg-slate-50 text-xs"><option value="">Todos los estados</option><option value="active" @selected(request('status')==='active')>Activos</option><option value="pending_verification" @selected(request('status')==='pending_verification')>Pendientes</option><option value="suspended" @selected(request('status')==='suspended')>Suspendidos</option></select><button class="rounded-xl bg-[#062c21] px-5 text-xs font-bold text-white">Filtrar</button><a href="{{ route('admin.companies.index', ['tab' => 'rendimiento']) }}" class="px-3 py-3 text-xs font-bold text-emerald-700">Limpiar</a>
        </form>
        <div class="overflow-hidden">
            <header class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center"><div><p class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Rendimiento comercial de hoy</p><h3 class="text-lg font-black text-slate-950">Empresas afiliadas</h3></div><a href="{{ route('admin.itineraries.index') }}" class="text-xs font-black text-emerald-700">Ver inventario de salidas →</a></header>
            <div class="overflow-x-auto"><table class="w-full min-w-[1250px] text-left text-xs"><thead class="bg-slate-50 text-[9px] font-black uppercase tracking-wider text-slate-400"><tr><th class="p-4">Empresa</th><th class="p-4">Administrador</th><th class="p-4 text-center">Salidas hoy</th><th class="p-4 text-center">Boletos hoy</th><th class="p-4">Ocupación</th><th class="p-4 text-right">GMV hoy</th><th class="p-4 text-right">Comisión</th><th class="p-4">Operación</th><th class="p-4 text-right">Gestión</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($companies as $company)
                @php($admin = $company->users->first(fn ($user) => $user->roles->contains('code', 'company_admin')))
                @php($fleet = (int) $company->registered_vessels_count + (int) $company->registered_aircraft_count)
                @php($enabledFleet = (int) $company->active_vessels_count + (int) $company->active_aircraft_count)
                @php($departures = (int) $company->route_departures_count + (int) $company->air_departures_count)
                <tr class="hover:bg-slate-50/70">
                    <td class="p-4"><a href="{{ route('admin.companies.show', $company) }}" class="block font-black text-slate-900 hover:text-emerald-700 hover:underline">{{ $company->commercial_name ?: $company->legal_name }}</a><span class="text-[10px] text-slate-400">RUC {{ $company->ruc }} · {{ match($company->modality){'aereo'=>' Aéreo','mixto'=>' +  Mixto',default=>' Fluvial'} }}</span></td>
                    <td class="p-4"><strong class="block text-slate-700">{{ $admin->name ?? 'Sin administrador' }}</strong><span class="text-[10px] text-slate-400">{{ $admin->email ?? 'Credencial pendiente' }}</span></td><td class="p-4 text-center text-base font-black">{{ $company->today_departures_count }}</td><td class="p-4 text-center text-base font-black">{{ $company->today_tickets_count }}</td>
                    <td class="p-4"><div class="flex items-center gap-2"><div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $company->today_occupancy }}%"></div></div><strong>{{ $company->today_occupancy }}%</strong></div></td>
                    <td class="p-4 text-right font-black">S/ {{ number_format((float) $company->today_gmv, 2) }}</td><td class="p-4 text-right"><strong class="text-emerald-700">S/ {{ number_format((float) $company->today_commission, 2) }}</strong><span class="block text-[9px] text-slate-400">{{ number_format((float) $company->commission_rate, 2) }}%</span></td>
                    <td class="p-4"><a href="{{ route('admin.companies.show', $company) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold hover:border-emerald-300 hover:bg-emerald-50"><span>{{ match($company->modality){'aereo'=>'','mixto'=>'',default=>''} }}</span><span>{{ \App\Support\SpanishCount::phrase($fleet, 'registrada', 'registradas') }}</span><span class="text-emerald-600">→</span></a><span class="mt-1 block text-[10px] {{ $company->pending_vessels_count?'font-bold text-amber-600':'text-slate-400' }}">{{ \App\Support\SpanishCount::phrase($enabledFleet, 'habilitada', 'habilitadas') }} · {{ $company->pending_vessels_count }} en revisión</span></td>
                    <td class="p-4"><div class="flex justify-end gap-2"><a href="{{ route('admin.companies.edit', $company) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-[10px] font-bold">Permisos / Editar</a><form method="POST" action="{{ route('admin.companies.toggle-status', $company) }}">@csrf @method('PATCH')<button class="rounded-lg px-3 py-2 text-[10px] font-bold {{ $company->status==='active'?'bg-rose-50 text-rose-700':'bg-emerald-50 text-emerald-700' }}">{{ $company->status==='active'?'Suspender':'Activar' }}</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="9" class="p-12 text-center text-slate-400">No se encontraron empresas con estos filtros.</td></tr>
            @endforelse
            </tbody></table></div><div class="border-t border-slate-100 p-4">{{ $companies->links() }}</div>
        </div>
    </section>
@endif

@if($activeTab === 'comisiones')
    <section class="min-h-[360px]">
        <form method="GET" action="{{ route('admin.companies.index') }}" class="flex flex-wrap gap-3 border-b border-slate-200 p-4 lg:px-6">
            <input type="hidden" name="tab" value="comisiones">
            <input type="search" name="commission_search" value="{{ request('commission_search') }}" placeholder="Buscar empresa o RUC" class="h-10 min-w-64 flex-1 rounded-xl border-slate-200 bg-slate-50 text-xs">
            <button class="rounded-xl bg-[#062c21] px-5 text-xs font-bold text-white">Filtrar</button>
            <a href="{{ route('admin.companies.index', ['tab' => 'comisiones']) }}" class="px-3 py-3 text-xs font-bold text-emerald-700">Limpiar</a>
        </form>
        <header class="border-b border-slate-100 p-5">
            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Convenio por empresa</p>
            <h3 class="text-lg font-black text-slate-950">Comisión que paga el pasajero</h3>
            <p class="mt-1 max-w-3xl text-xs text-slate-500">Cada empresa tiene su porcentaje. En la web lo paga el viajero y la empresa recibe su tarifa completa. El cambio pide un motivo, queda auditado y aplica solo a las ventas nuevas.</p>
        </header>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-xs">
                <thead class="bg-slate-50 text-[9px] font-black uppercase tracking-wider text-slate-400">
                    <tr><th class="p-4">Empresa</th><th class="p-4">Modalidad</th><th class="p-4">Estado</th><th class="p-4">Comisión al pasajero</th><th class="p-4 text-right">Acciones</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($commissionCompanies as $company)
                    <tr>
                        <td class="p-4">
                            <a href="{{ route('admin.companies.show', $company) }}" class="font-black text-slate-900 hover:text-emerald-700">{{ $company->commercial_name ?: $company->legal_name }}</a>
                            <span class="mt-0.5 block text-[10px] text-slate-400">RUC {{ $company->ruc }}</span>
                        </td>
                        <td class="p-4">{{ match($company->modality){'aereo'=>'Aérea','mixto'=>'Mixta',default=>'Fluvial'} }}</td>
                        <td class="p-4">{{ match($company->status){'active'=>'Activa','suspended'=>'Suspendida','pending'=>'Pendiente','pending_verification'=>'Por verificar',default=>$company->status} }}</td>
                        <td class="p-4">
                            <form method="POST" action="{{ route('admin.companies.commission.update', $company) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="commission_rate" required min="0" max="100" step="0.01" value="{{ number_format((float) $company->commission_rate, 2, '.', '') }}" class="h-10 w-24 rounded-lg border-slate-200 text-sm font-bold">
                                <span class="font-bold text-slate-500">%</span>
                                <input name="reason" required minlength="5" maxlength="500" placeholder="Motivo del cambio" class="h-10 w-44 rounded-lg border-slate-200 text-xs">
                                <button class="rounded-lg bg-[#062c21] px-3 py-2 text-[10px] font-black text-white">Guardar</button>
                            </form>
                        </td>
                        <td class="p-4 text-right">
                            @if((float) $company->commission_rate > 0)
                                <form method="POST" action="{{ route('admin.companies.commission.update', $company) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="commission_rate" value="0">
                                    <input name="reason" required minlength="5" maxlength="500" placeholder="Motivo" class="h-8 w-28 rounded-lg border-slate-200 text-[10px]">
                                    <button class="rounded-lg bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-700">Quitar</button>
                                </form>
                            @else
                                <span class="text-[10px] font-bold text-slate-400">Sin comisión</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-12 text-center text-slate-400">No hay empresas de transporte con esta búsqueda.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
</x-admin.module-workspace>
@endsection
