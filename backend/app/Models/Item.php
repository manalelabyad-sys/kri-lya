<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Annonce d'un objet proposé à la location (CDC 5.2).
 *
 * RG1 : un utilisateur ne modifie/supprime que ses propres annonces
 *       (appliqué côté serveur dans ItemController et par la policy).
 */
#[Fillable([
    'owner_id', 'category_id', 'name', 'description', 'price_per_day', 'deposit_amount', 'city',
    'address', 'photos', 'available_from', 'available_to', 'conditions',
    'apparent_state', 'accessories', 'serial_number', 'status',
])]
class Item extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'published', 'suspended'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'accessories' => 'array',
            'price_per_day' => 'decimal:2',
            'available_from' => 'date',
            'available_to' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Filtrage de la recherche (CDC 5.3 / US5 / EF4) :
     * mots-clés, catégorie, lieu (ville), prix min/max.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', 'like', $filters['city']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('price_per_day', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('price_per_day', '<=', $filters['max_price']);
        }

        return $query;
    }

    /** Uniquement les annonces publiées sont visibles publiquement (US5). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
