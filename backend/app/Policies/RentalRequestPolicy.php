<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\RentalRequest;
use App\Models\User;

/**
 * RG5 : seul le propriétaire de l'objet peut accepter ou refuser une demande.
 * RG6 : une location n'est pas terminée tant qu'une contestation est ouverte.
 *
 * ENF2 : vérifié côté serveur, jamais seulement dans l'interface.
 */
class RentalRequestPolicy
{
    /** Consultation : locataire, propriétaire de l'objet, ou admin. */
    public function view(User $user, RentalRequest $request): bool
    {
        return $user->id === $request->tenant_id
            || $user->id === $request->owner_id
            || $user->role === 'admin';
    }

    /** Accepter / refuser : propriétaire de l'objet uniquement (RG5). */
    public function decide(User $user, RentalRequest $request): bool
    {
        return $user->id === $request->owner_id;
    }

    /** Annulation : le locataire, tant que la demande n'est pas tranchée. */
    public function cancel(User $user, RentalRequest $request): bool
    {
        $isTenant = $user->id === $request->tenant_id;

        return $isTenant && in_array($request->status, [
            RentalRequest::STATUS_PENDING,
            RentalRequest::STATUS_ACCEPTED,
        ], true);
    }

    /** Clôture : propriétaire ou locataire, jamais si un litige est ouvert (RG6). */
    public function complete(User $user, RentalRequest $request): bool
    {
        $isParty = $user->id === $request->tenant_id || $user->id === $request->owner_id;

        return $isParty
            && $request->status === RentalRequest::STATUS_ACCEPTED
            && ! $this->hasOpenDispute($request);
    }

    private function hasOpenDispute(RentalRequest $request): bool
    {
        // RG6 – Sprint 4 : la table disputes n'existe pas encore.
        // Le statut "Litige ouvert" porte déjà l'information.
        return $request->status === RentalRequest::STATUS_DISPUTE;
    }
}
