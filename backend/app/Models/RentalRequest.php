<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Demande de location (CDC 5.4, 6.1).
 *
 * Les 6 statuts du CDC 6.1 et leurs transitions :
 *
 *   En attente ──► Acceptée ──► Terminée
 *        │              │
 *        │              └──► Litige ouvert ──► Terminée
 *        ├──► Refusée
 *        └──► Annulée
 *
 * RG6 : une location n'est pas considérée comme terminée tant qu'une
 *       contestation est ouverte (contrôle à la clôture, Sprint 4).
 */
#[Fillable([
    'item_id', 'tenant_id', 'owner_id', 'start_date', 'end_date', 'days',
    'price_per_day', 'estimated_price', 'status', 'owner_note',
    'accepted_at', 'completed_at',
])]
class RentalRequest extends Model
{
    use HasFactory;

    /** Statuts (CDC 6.1). */
    public const STATUS_PENDING = 'pending';           // En attente
    public const STATUS_ACCEPTED = 'accepted';         // Acceptée
    public const STATUS_REFUSED = 'refused';           // Refusée
    public const STATUS_CANCELLED = 'cancelled';       // Annulée
    public const STATUS_COMPLETED = 'completed';       // Terminée
    public const STATUS_DISPUTE = 'dispute_open';      // Litige ouvert

    /**
     * Libellés français affichés à l'utilisateur.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'En attente',
        self::STATUS_ACCEPTED => 'Acceptée',
        self::STATUS_REFUSED => 'Refusée',
        self::STATUS_CANCELLED => 'Annulée',
        self::STATUS_COMPLETED => 'Terminée',
        self::STATUS_DISPUTE => 'Litige ouvert',
    ];

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return array_keys(self::STATUS_LABELS);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'price_per_day' => 'decimal:2',
            'estimated_price' => 'decimal:2',
            'days' => 'integer',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<User, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<HandoverRecord, $this> */
    public function handovers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HandoverRecord::class);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<Dispute, $this> */
    public function disputes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<AuditLog, $this> */
    public function auditLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AuditLog::class, 'subject_id')->where('subject_type', 'RentalRequest');
    }

    /**
     * RG4 – une réservation confirmée (Acceptée) bloque la période.
     * Chevauchement : [startA, endA] ∩ [startB, endB] ≠ ∅.
     */
    public function scopeConflicting(Builder $query, int $itemId, string $start, string $end, ?int $excludeId = null): Builder
    {
        return $query
            ->where('item_id', $itemId)
            ->where('status', self::STATUS_ACCEPTED)
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->when($excludeId, fn (Builder $q) => $q->whereKeyNot($excludeId));
    }

    /** Demandes envoyées par l'utilisateur (tableau de bord, US8). */
    public function scopeSentBy(Builder $query, int $userId): Builder
    {
        return $query->where('tenant_id', $userId);
    }

    /** Demandes reçues sur les annonces de l'utilisateur (US7). */
    public function scopeReceivedBy(Builder $query, int $userId): Builder
    {
        return $query->where('owner_id', $userId);
    }
}
