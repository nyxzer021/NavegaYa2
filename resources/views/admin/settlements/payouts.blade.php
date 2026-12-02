@extends('layouts.admin')

@section('title', 'Pagos a empresas · NavegaYA')

@section('content')
<div class="mx-auto max-w-[1600px] space-y-5 pb-8">
    <x-admin.page-hero class="!mb-0" eyebrow="Dinero" title="Pagos a empresas" description="Lo vendido por la web entra a la cuenta de NavegaYA. Aquí ves cuánto se le debe a cada empresa por sus pasajes y registras cada transferencia que le haces." />

    @if(session('success'))<p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800">{{ $errors->first() }}</p>@endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-black text-slate-900">Lo que se le debe a cada empresa</h2>
            <p class="text-[10px] text-slate-400">Saldo de hoy por los pasajes vendidos en la web, ya descontadas las devoluciones y los pagos registrados. El cargo de servicio no se incluye: es de NavegaYA.</p>
        </header>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-left text-xs">
                <thead class="bg-slate-50 text-[9px] font-black uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="p-4">Empresa</th>
                        <th class="p-4 text-right">Falta pagar a la empresa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($balances as $balance)
                    <tr>
                        <td class="p-4">
                            <a href="{{ route('admin.companies.show', $balance->organization) }}" class="font-black text-slate-900 hover:text-emerald-700">{{ $balance->organization->commercial_name ?: $balance->organization->legal_name }}</a>
                            <span class="mt-0.5 block text-[9px] text-slate-400">RUC {{ $balance->organization->ruc }}</span>
                        </td>
                        <td class="p-4 text-right font-black {{ $balance->pending > 0 ? 'text-amber-700' : 'text-slate-400' }}" data-pending-for="{{ $balance->organization->id }}">S/ {{ number_format($balance->pending, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="p-12 text-center text-slate-400">No hay empresas de transporte.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-black text-slate-900">{{ __('collections.admin_title') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('collections.admin_text') }}</p>
        </header>
        <form method="POST" action="{{ route('admin.commissions.payouts.store', $organizations->first() ?? 0) }}" class="grid gap-3 border-b border-slate-100 p-5 md:grid-cols-6" id="payout-form">
            @csrf
            <label class="text-xs font-bold text-slate-600 md:col-span-2">Empresa
                <select name="organization_id" required class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm" onchange="this.form.action='{{ url('/admin/comisiones-facturacion') }}/'+this.value+'/pagos'">
                    @foreach($organizations as $company)
                        <option value="{{ $company->id }}">{{ $company->commercial_name ?: $company->legal_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-bold text-slate-600">{{ __('collections.paid_on') }}<input type="date" name="paid_on" required value="{{ now()->timezone('America/Lima')->toDateString() }}" class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm"></label>
            <label class="text-xs font-bold text-slate-600">{{ __('collections.amount') }}<input type="number" name="amount" required min="0.01" step="0.01" class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm"></label>
            <label class="text-xs font-bold text-slate-600">{{ __('collections.method') }}<input name="method" required maxlength="40" class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm"></label>
            <label class="text-xs font-bold text-slate-600">{{ __('collections.operation') }}<input name="operation_number" required maxlength="80" class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm"></label>
            <label class="text-xs font-bold text-slate-600 md:col-span-4">{{ __('collections.note') }}<input name="note" maxlength="500" class="mt-1 h-10 w-full rounded-lg border-slate-200 text-sm"></label>
            <button class="h-10 self-end rounded-lg bg-[#062c21] px-4 text-xs font-black text-white">{{ __('collections.record') }}</button>
        </form>
        <div class="divide-y divide-slate-100">
            @forelse($payouts as $payout)
                <article class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 text-sm">
                    <div>
                        <p class="font-bold text-slate-900">{{ $payout->organization?->commercial_name ?: $payout->organization?->legal_name }} · {{ $payout->method }} · {{ $payout->operation_number }}</p>
                        <p class="text-xs text-slate-500">{{ $payout->paid_on?->format('d/m/Y') }} · S/ {{ number_format((float) $payout->amount, 2) }} · {{ $payout->status === 'voided' ? __('collections.state_voided') : __('collections.state_paid') }}</p>
                        @foreach($payout->items as $item)
                            <p class="text-xs text-slate-600">{{ $item->payment?->reservation?->code }} · S/ {{ number_format((float) $item->amount, 2) }}</p>
                        @endforeach
                        @if($payout->void_reason)<p class="text-xs text-rose-700">{{ $payout->void_reason }}</p>@endif
                    </div>
                    @if($payout->status === 'paid')
                        <form method="POST" action="{{ route('admin.commissions.payouts.void', $payout) }}" class="flex items-center gap-2">
                            @csrf
                            <input name="reason" required minlength="5" maxlength="500" placeholder="{{ __('collections.void_reason') }}" class="h-10 w-56 rounded-lg border-slate-200 text-sm">
                            <button class="h-10 rounded-lg border border-slate-300 px-3 text-xs font-bold text-slate-700">{{ __('collections.void') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-400">{{ __('collections.empty_payouts') }}</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
