<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Procès-verbal d'état des lieux : UN « pickup » (remise) et UN
 * « return » (retour) maximum par location (Sprint 4).
 *
 * Sécurité :
 *  - établi par une des deux parties, CONFIRMÉ par l'autre
 *    (double validation = preuve partagée) ;
 *  - photos téléversées côté serveur : l'horodatage est celui de
 *    la base, pas celui du téléphone ;
 *  - la caution remise à la remise est notée ici (CDC : aucun
 *    paiement en ligne, l'argent circule en espèces).
 */
#[Fillable([
    'rental_request_id', 'type', 'checklist', 'photos', 'notes',
    'deposit_amount', 'recorded_by', 'confirmed_by', 'confirmed_at',
])]
class HandoverRecord extends Model
{
    public const TYPE_PICKUP = 'pickup';
    public const TYPE_RETURN = 'return';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'photos' => 'array',
            'deposit_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RentalRequest, $this> */
    public function rental(): BelongsTo
    {
        return $this->belongsTo(RentalRequest::class, 'rental_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }
}
