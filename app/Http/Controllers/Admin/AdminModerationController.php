<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyReview;
use App\Models\ContentReport;
use App\Models\Organization;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSanction;
use App\Support\AuditRecorder;
use App\Support\ModerationQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminModerationController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ModerationQueue::TYPES))],
            'status' => ['nullable', 'in:pending,published,hidden'],
            'tab' => ['nullable', 'in:queue,blocked,words'],
        ]);
        $tab = $data['tab'] ?? 'queue';
        $status = $data['status'] ?? 'pending';
        $words = ModerationQueue::words();
        $terms = collect(preg_split('/\R/', $words))->map(fn ($word) => ModerationQueue::normalize($word))->filter();
        $cards = collect();
        if ($tab === 'queue') {
            foreach (isset($data['type']) ? [$data['type']] : array_keys(ModerationQueue::TYPES) as $type) {
                $items = ModerationQueue::query($type)->whereIn(ModerationQueue::statusColumn($type), ModerationQueue::statuses($type, $status))
                    ->when($type === 'reporte' && $status !== 'pending', fn ($q) => $q->where('resolution', $status === 'published' ? 'keep' : 'hide'))->get();
                foreach ($items as $item) {
                    $card = ModerationQueue::card($type, $item);
                    $normalized = ModerationQueue::normalize((string) $card['text']);
                    $card['flagged'] = $terms->contains(fn ($word) => str_contains($normalized, $word));
                    $cards->push($card);
                }
            }
        }
        $page = max(1, $request->integer('page', 1));
        $cards = $cards->sortBy([['flagged', 'desc'], ['date', 'desc'], ['type', 'asc'], ['id', 'desc']])->values();
        $cards = new LengthAwarePaginator($cards->forPage($page, 20), $cards->count(), 20, $page, ['path' => $request->url(), 'query' => $request->query()]);
        $blocks = $tab === 'blocked' ? UserSanction::with(['user', 'moderator'])->whereIn('kind', ['ban', 'suspension'])->whereNull('revoked_at')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->latest()->paginate(20)->withQueryString() : null;

        return view('admin.moderation.index', compact('cards', 'status', 'tab', 'words', 'blocks'));
    }

    public function decide(Request $request, string $type, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,hide,block'],
            'reason' => ['required_unless:action,publish', 'nullable', Rule::in(array_keys(ModerationQueue::REASONS))],
            'note' => ['required_if:reason,otro', 'nullable', 'string', 'max:350'],
            'duration' => ['required_if:action,block', 'nullable', 'in:7,30,permanent'],
        ]);
        DB::transaction(function () use ($data, $type, $id, $request) {
            $item = ModerationQueue::query($type)->lockForUpdate()->findOrFail($id);
            $card = ModerationQueue::card($type, $item);
            $author = $card['author'];
            if ($type === 'reporte') {
                $target = ModerationQueue::target($item);
                $author = $target?->user ?? $target?->profileAuthor;
            }
            $reason = trim((ModerationQueue::REASONS[$data['reason'] ?? ''] ?? '').' '.($data['note'] ?? ''));
            if ($data['action'] === 'block') {
                abort_unless($author, 422, 'No se conoce el autor de este contenido.');
                $author = User::lockForUpdate()->findOrFail($author->id);
                abort_if($author->is($request->user()) || $author->roles()->where('code', 'super_admin')->exists(), 403);
                $permanent = $data['duration'] === 'permanent';
                $block = UserSanction::create(['user_id' => $author->id, 'kind' => $permanent ? 'ban' : 'suspension',
                    'ends_at' => $permanent ? null : now()->addDays((int) $data['duration']), 'reason' => $reason, 'created_by' => $request->user()->id,
                    'content_type' => $type, 'content_id' => $id, 'content_summary' => ModerationQueue::TYPES[$type].' · '.$card['where'].' · '.$card['text']]);
                $affected = ModerationQueue::hideByAuthor($author, $reason);
                AuditRecorder::record($request, 'user_sanction_created', $block, ['reason' => $reason, 'user_id' => $author->id, 'hidden' => $affected]);
            }
            abort_if($data['action'] === 'publish' && $author && UserSanction::activeBlock($author), 422, 'El autor está bloqueado.');
            ModerationQueue::publish($type, $item, $data['action'] === 'publish', $reason);
            AuditRecorder::record($request, 'content_moderated', $item, $data);
        });

        return back()->with('success', 'Decisión guardada.');
    }

    public function words(Request $request): RedirectResponse
    {
        $data = $request->validate(['words' => ['nullable', 'string', 'max:8000']]);
        $setting = SystemSetting::updateOrCreate(['key' => 'moderation_words'], ['value' => trim($data['words'] ?? '')]);
        AuditRecorder::record($request, 'moderation_words_updated', $setting, []);

        return back()->with('success', 'Lista de palabras guardada.');
    }

    public function revoke(Request $request, UserSanction $sanction): RedirectResponse
    {
        if (UserSanction::whereKey($sanction)->whereNull('revoked_at')->update(['revoked_at' => now()])) {
            AuditRecorder::record($request, 'user_sanction_revoked', $sanction, ['user_id' => $sanction->user_id]);
        }

        return back()->with('success', 'Bloqueo retirado.');
    }

    public function moderateReview(Request $request, CompanyReview $review): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['publish', 'reject'])], 'notes' => ['nullable', 'string', 'max:1000']]);
        $review->update(['status' => $data['decision'] === 'publish' ? 'published' : 'rejected']);

        AuditRecorder::record($request, 'content_moderated', $review, $data);

        return back()->with('success', $data['decision'] === 'publish' ? 'Opinión publicada.' : 'Opinión rechazada.');
    }

    public function resolve(Request $request, ContentReport $report): RedirectResponse
    {
        $data = $request->validate(['resolution' => ['required', Rule::in(['keep', 'hide'])], 'moderator_notes' => ['required', 'string', 'max:1500']]);
        if ($data['resolution'] === 'hide') {
            match ($report->content_type) {
                'company_review' => CompanyReview::whereKey($report->content_id)->update(['status' => 'rejected']),
                'company_profile' => Organization::whereKey($report->content_id)->update(['profile_content_status' => 'hidden']),
                default => null,
            };
        } elseif ($report->content_type === 'company_profile') {
            Organization::whereKey($report->content_id)->update(['profile_content_status' => 'published']);
        }
        $report->update($data + ['status' => 'resolved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        AuditRecorder::record($request, 'report_resolved', $report, $data);

        return back()->with('success', 'Caso resuelto y registrado en el historial.');
    }

    public function moderateProfile(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['publish', 'hide'])]]);
        $organization->update(['profile_content_status' => $data['decision'] === 'publish' ? 'published' : 'hidden']);

        AuditRecorder::record($request, 'content_moderated', $organization, $data);

        return back()->with('success', $data['decision'] === 'publish' ? 'Imágenes del perfil publicadas.' : 'Imágenes del perfil rechazadas.');
    }
}
