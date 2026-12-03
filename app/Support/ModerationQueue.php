<?php

namespace App\Support;

use App\Models\CompanyReview;
use App\Models\ContentReport;
use App\Models\DestinationImageReview;
use App\Models\DestinationListing;
use App\Models\DestinationReview;
use App\Models\Organization;
use App\Models\OrganizationPhoto;
use App\Models\PhotoComment;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ModerationQueue
{
    public const TYPES = [
        'empresa' => 'Opinión de empresa', 'negocio' => 'Opinión de negocio', 'destino' => 'Opinión de destino',
        'comentario' => 'Comentario de foto', 'foto' => 'Foto de empresa', 'guia' => 'Opinión de foto de la guía',
        'reporte' => 'Reporte de usuario', 'perfil' => 'Cambio de perfil', 'ficha' => 'Ficha de negocio',
    ];

    public const REASONS = ['sexual' => 'Contenido sexual', 'odio' => 'Racismo u odio', 'acoso' => 'Insultos o acoso', 'estafa' => 'Estafa o spam', 'otro' => 'Otro'];

    public static function query(string $type): Builder
    {
        return match ($type) {
            'empresa' => CompanyReview::with('user', 'organization')->whereHas('organization', fn ($q) => $q->where('type', '!=', 'marketplace_business')),
            'negocio' => CompanyReview::with('user', 'organization.marketplaceListings')->whereHas('organization', fn ($q) => $q->where('type', 'marketplace_business')),
            'destino' => DestinationReview::with('user', 'city'),
            'comentario' => PhotoComment::with('user', 'photo.organization'),
            'foto' => OrganizationPhoto::with('organization', 'author'),
            'guia' => DestinationImageReview::with('user', 'image.listing'),
            'reporte' => ContentReport::with('reporter'),
            'perfil' => Organization::with(['profileAuthor', 'banners'])->where('type', 'transport_company'),
            'ficha' => DestinationListing::with('owner', 'city'),
            default => abort(404),
        };
    }

    public static function statusColumn(string $type): string
    {
        return $type === 'perfil' ? 'profile_content_status' : 'status';
    }

    public static function statuses(string $type, string $state): array
    {
        if ($type === 'reporte') {
            return [$state === 'pending' ? 'open' : 'resolved'];
        }
        if ($state === 'pending') {
            return [$type === 'ficha' ? 'pending_review' : 'pending'];
        }
        if ($state === 'published') {
            return $type === 'negocio' ? ['approved', 'published'] : ['published'];
        }

        return match ($type) {
            'ficha' => ['observed', 'rejected', 'suspended'],
            'empresa','negocio','destino' => ['rejected', 'hidden'],
            default => ['hidden'],
        };
    }

    public static function target(ContentReport $report): ?Model
    {
        return match ($report->content_type) {
            'company_review' => CompanyReview::find($report->content_id),
            'company_profile' => Organization::find($report->content_id),
            default => null,
        };
    }

    public static function card(string $type, Model $item): array
    {
        $author = match ($type) {
            'foto' => $item->author, 'perfil' => $item->profileAuthor, 'ficha' => $item->owner,
            'reporte' => $item->reporter, default => $item->user,
        };
        $listing = match ($type) {
            'ficha' => $item, 'guia' => $item->image?->listing, 'negocio' => $item->organization?->marketplaceListings->first(), default => null,
        };
        $org = match ($type) {
            'perfil' => $item, 'empresa','foto' => $item->organization, 'comentario' => $item->photo?->organization, default => null,
        };
        $target = $type === 'reporte' ? self::target($item) : null;
        if ($target) {
            $org = $target instanceof Organization ? $target : $target->organization;
        }
        $text = match ($type) {
            'reporte' => trim($item->reason.' · '.$item->details."\n".($target?->comment ?? $target?->public_description)),
            'perfil' => $item->public_description, 'ficha' => $item->description, 'foto' => $item->caption,
            'comentario' => $item->body, default => $item->comment,
        };
        $images = match ($type) {
            'perfil' => [$item->logo_path, $item->cover_image_path, ...$item->banners->pluck('path')], 'foto' => [$item->path],
            'guia' => [$item->image?->path], 'comentario' => [$item->photo?->path], 'ficha' => [$item->banner_path],
            default => [],
        };

        return [
            'type' => $type, 'id' => $item->id, 'author' => $author, 'text' => $text,
            'blockable' => $type === 'reporte' ? (bool) ($target?->user_id ?? $target?->profile_author_id) : (bool) $author,
            'where' => $listing?->name ?? $org?->commercial_name ?? $org?->legal_name ?? $item->city?->name,
            'url' => $listing ? route('guide.show', $listing) : ($org ? route('companies.show', $org) : ($type === 'destino' ? route('discover.show', $item->destination_city_id) : null)),
            'images' => array_map(fn ($path) => StoredFiles::publicUrl($path), array_filter($images)),
            'date' => $item->updated_at, 'rating' => $item->rating,
        ];
    }

    public static function publish(string $type, Model $item, bool $publish, string $reason): void
    {
        $state = self::statuses($type, $publish ? 'published' : 'hidden')[0];
        $data = [self::statusColumn($type) => $state];
        if ($type === 'ficha') {
            $data += ['is_active' => $publish, 'moderation_notes' => $publish ? null : $reason];
        }
        if ($type === 'reporte') {
            $data += ['resolution' => $publish ? 'keep' : 'hide', 'moderator_notes' => $reason, 'reviewed_at' => now(), 'reviewed_by' => auth()->id()];
            if ($target = self::target($item)) {
                self::publish($target instanceof Organization ? 'perfil' : 'empresa', $target, $publish, $reason);
            }
        }
        $item->update($data);
    }

    public static function hideByAuthor(User $author, string $reason): array
    {
        $affected = [];
        foreach (array_keys(self::TYPES) as $type) {
            if ($type === 'reporte') {
                continue;
            }
            $column = match ($type) {
                'perfil' => 'profile_author_id', 'foto' => 'author_id', 'ficha' => 'owner_user_id', default => 'user_id',
            };
            $data = [self::statusColumn($type) => self::statuses($type, 'hidden')[0]];
            if ($type === 'ficha') {
                $data += ['is_active' => false, 'moderation_notes' => $reason];
            }
            $affected[$type] = self::query($type)->where($column, $author->id)
                ->whereIn(self::statusColumn($type), self::statuses($type, 'published'))->update($data);
        }

        return $affected;
    }

    public static function words(): string
    {
        return SystemSetting::value('moderation_words', "idiota\nestafa\npornografía");
    }

    public static function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(Str::ascii($value)));
    }
}
