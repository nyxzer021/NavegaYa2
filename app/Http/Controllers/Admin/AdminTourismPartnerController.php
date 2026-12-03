<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DestinationListing;
use App\Support\AuditRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminTourismPartnerController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = ['pending_review' => 'Por revisar', 'published' => 'Publicados', 'observed' => 'Observados', 'rejected' => 'Rechazados', 'suspended' => 'Suspendidos'];
        $status = $request->string('status', 'pending_review')->value();
        abort_unless(isset($tabs[$status]), 404);
        $partners = DestinationListing::with(['city', 'images', 'businessCategory', 'organization.subscriptions.plan'])
            ->where('status', $status)->orderBy('name')->paginate(18)->withQueryString();

        return view('admin.tourism-partners.index', compact('tabs', 'partners', 'status'));
    }

    public function moderate(Request $request, DestinationListing $listing): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['publish', 'observe', 'reject', 'suspend'])], 'moderation_notes' => ['required_unless:decision,publish', 'nullable', 'string', 'max:1500']]);
        $listing->update(['status' => match ($data['decision']) {
            'publish' => 'published','observe' => 'observed', 'suspend' => 'suspended',default => 'rejected'
        }, 'is_active' => $data['decision'] === 'publish', 'moderation_notes' => $data['moderation_notes'] ?? null]);
        if ($data['decision'] === 'publish' && $listing->organization) {
            $listing->organization->update(['status' => 'active', 'verified_at' => $listing->organization->verified_at ?: now()]);
            if ($listing->owner_user_id) {
                $listing->organization->users()->updateExistingPivot($listing->owner_user_id, ['status' => 'active']);
            }
        }
        AuditRecorder::record($request, 'listing.'.$data['decision'], $listing, ['name' => $listing->name, 'notes' => $data['moderation_notes'] ?? null], $listing->organization_id);

        return back()->with('success', 'Decisión de moderación registrada.');
    }
}
