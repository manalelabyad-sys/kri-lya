<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RG7 – journal d'audit : « toute modification de statut est
 * journalisée » (qui, quoi, sur quoi, quand, depuis où).
 *
 * Table en INSERT uniquement : l'application ne met jamais à jour
 * ni ne supprime une entrée.
 */
#[Fillable(['actor_id', 'action', 'subject_type', 'subject_id', 'ip', 'changes'])]
class AuditLog extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Écrit une entrée de journal (RG7).
     *
     * @param  array<string, mixed>  $changes
     */
    public static function record(
        ?int $actorId,
        string $action,
        string $subjectType,
        int $subjectId,
        array $changes = [],
        ?string $ip = null,
    ): void {
        self::create([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip' => $ip,
            'changes' => $changes ?: null,
        ]);
    }
}
