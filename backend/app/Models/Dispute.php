<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Litige / contestation (CDC 6.1, RG6).
 *
 * Ouvert par une des deux parties pendant la location ou 48 h après
 * la confirmation du retour. Tant qu'il est « open », la location
 * ne peut pas être clôturée (RentalRequestPolicy::complete).
 *
 * Décision : administrateur (EF13), éventuellement avec retenue
 * sur la caution – toujours justifiée par les photos des 2 côtés.
 */
#[Fillable([
    'rental_request_id', 'opened_by', 'reason', 'description', 'photos',
    'responded_by', 'response_description', 'response_photos', 'responded_at',
    'status', 'resolution', 'deposit_deducted', 'resolution_note',
    'resolved_by', 'resolved_at', 'previous_status',
])]
class Dispute extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';

    public const REASON_MISSING_PART = 'missing_part';   // pièce retirée
    public const REASON_DAMAGED = 'damaged';             // objet abîmé
    public const REASON_NOT_RETURNED = 'not_returned';   // non restitué
    public const REASON_OTHER = 'other';

    /** @var array<string, string> */
    public const REASON_LABELS = [
        self::REASON_MISSING_PART => 'Pièce manquante',
        self::REASON_DAMAGED => 'Objet endommagé',
        self::REASON_NOT_RETURNED => 'Objet non restitué',
        self::REASON_OTHER => 'Autre motif',
    ];

    /** @var array<string, string> */
    public const RESOLUTION_LABELS = [
        'deposit_deducted' => 'Retenue sur la caution',
        'no_fault' => 'Sans faute',
        'amicable' => 'Accord amiable',
    ];

    /** @return array<int, string> */
    public static function reasons(): array
    {
        return array_keys(self::REASON_LABELS);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'response_photos' => 'array',
            'deposit_deducted' => 'decimal:2',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RentalRequest, $this> */
    public function rental(): BelongsTo
    {
        return $this->belongsTo(RentalRequest::class, 'rental_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
