<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessCategory extends Model
{
    public const ICONS = [
        'hotel' => 'Hotel', 'bed' => 'Cama', 'utensils' => 'Plato', 'coffee' => 'Café',
        'sailboat' => 'Bote', 'tree' => 'Árbol', 'store' => 'Tienda', 'map-pin' => 'Mapa',
        'compass' => 'Excursión', 'routes' => 'Transporte', 'plane' => 'Avión', 'ticket' => 'Entrada',
    ];

    public function iconName(): string
    {
        return isset(self::ICONS[$this->icon]) ? $this->icon : match ($this->icon) {
            '🏨' => 'hotel', '🛖' => 'bed', '🍽️' => 'utensils', '🌿' => 'tree',
            '🚤' => 'sailboat', '🚐' => 'routes', '🧭' => 'compass', default => 'store',
        };
    }

    protected $fillable = ['code', 'listing_type', 'name', 'icon', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(DestinationListing::class);
    }
}
