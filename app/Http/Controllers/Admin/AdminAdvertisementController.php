<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Support\AuditRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAdvertisementController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = ['lead_pending' => 'Por revisar', 'active' => 'Publicadas', 'paused' => 'Pausadas', 'rejected' => 'Rechazadas', 'expired' => 'Vencidas'];
        $status = $request->string('status', 'lead_pending')->value();
        abort_unless(isset($tabs[$status]), 404);
        $ads = Advertisement::query()
            ->when($status === 'expired', fn ($q) => $q->where(fn ($q) => $q->where('status', 'expired')->orWhere(fn ($q) => $q->whereIn('status', ['active', 'paused'])->whereDate('ends_on', '<', today()))),
                fn ($q) => $q->whereIn('status', $status === 'lead_pending' ? ['lead_pending', 'pending'] : [$status])
                    ->when(in_array($status, ['active', 'paused'], true), fn ($q) => $q->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))))
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($nested) => $nested
                ->where('business_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('contact_name', 'like', '%'.$request->string('search').'%')
                ->orWhere('phone_whatsapp', 'like', '%'.$request->string('search').'%')))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.advertisements.index', [
            'ads' => $ads,
            'status' => $status,
            'tabs' => $tabs,
            'carouselAds' => Advertisement::query()
                ->active()
                ->where(fn ($query) => $query
                    ->whereJsonContains('placements', 'home_carousel')
                    ->orWhereJsonContains('placements', 'home_hero'))
                ->orderBy('views')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(): never
    {
        abort(403);
    }

    public function update(): never
    {
        abort(403);
    }

    public function reject(Request $request, Advertisement $ad): RedirectResponse
    {
        abort_unless(in_array($ad->status, ['pending', 'lead_pending'], true), 422);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1500']]);
        $ad->update(['status' => 'rejected', 'admin_notes' => $data['reason']]);
        AuditRecorder::record($request, 'campaign.rejected', $ad, $data, $ad->organization_id);

        return back()->with('success', 'El negocio ya puede ver el motivo del rechazo.');
    }

    public function approve(Request $request, Advertisement $ad): RedirectResponse
    {
        abort_unless(in_array($ad->status, ['pending', 'lead_pending'], true), 422);
        $this->ensureCarouselCapacity(['status' => 'active', 'placements' => $ad->placements], $ad);
        $startsOn = $ad->starts_on ?: today();
        $subscription = $ad->organization?->subscriptions()->with('plan')->where('status', 'active')->latest()->first();
        $benefits = $subscription?->benefits_snapshot ?: ($subscription?->plan?->benefits ?? []);
        $duration = data_get($benefits, 'campaign_days');
        $endsOn = $ad->ends_on;
        if (! $endsOn && is_numeric($duration) && (int) $duration > 0) {
            $endsOn = $startsOn->copy()->addDays((int) $duration);
        }
        $ad->update(['status' => 'active', 'starts_on' => $startsOn, 'ends_on' => $endsOn]);
        AuditRecorder::record($request, 'campaign.approved', $ad, ['business' => $ad->business_name, 'ends_on' => $endsOn?->toDateString()], $ad->organization_id);

        return back()->with('success', 'Anuncio aprobado y publicado.');
    }

    public function pause(Request $request, Advertisement $ad): RedirectResponse
    {
        abort_unless($ad->status === 'active', 422);
        $ad->update(['status' => 'paused']);
        AuditRecorder::record($request, 'campaign.paused', $ad, ['business' => $ad->business_name], $ad->organization_id);

        return back()->with('success', 'Anuncio pausado.');
    }

    public function resume(Request $request, Advertisement $ad): RedirectResponse
    {
        abort_unless($ad->status === 'paused' && (! $ad->ends_on || $ad->ends_on->gte(today())), 422);
        $this->ensureCarouselCapacity(['status' => 'active', 'placements' => $ad->placements], $ad);
        $ad->update(['status' => 'active']);
        AuditRecorder::record($request, 'campaign.resumed', $ad, ['business' => $ad->business_name], $ad->organization_id);

        return back()->with('success', 'Anuncio reactivado.');
    }

    private function ensureCarouselCapacity(array $data, ?Advertisement $advertisement = null): void
    {
        $placements = $data['placements'] ?? [];
        if (($data['status'] ?? null) !== 'active' || ! array_intersect(['home_carousel', 'home_hero'], $placements)) {
            return;
        }

        $active = Advertisement::query()->active()
            ->where(fn ($query) => $query->whereJsonContains('placements', 'home_carousel')->orWhereJsonContains('placements', 'home_hero'))
            ->when($advertisement, fn ($query) => $query->whereKeyNot($advertisement->getKey()))
            ->count();

        if ($active >= 6) {
            throw ValidationException::withMessages(['status' => 'El carrusel ya tiene 6 campañas activas. Pausa una antes de activar otra.']);
        }
    }
}
