<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

/**
 * RG1 : un utilisateur ne peut modifier ou supprimer que ses propres annonces.
 * RG5 : (pour les demandes) seul le propriétaire décide — cf. RentalRequestPolicy.
 *
 * ENF2 : autorisations vérifiées côté serveur, jamais seulement dans l'interface.
 */
class ItemPolicy
{
    /** Lecture : publication publique (US5 – visiteur non inscrit inclus). */
    public function view(User $user, Item $item): bool
    {
        return $item->status === 'published' || $this->owns($user, $item);
    }

    /** Création : tout utilisateur inscrit. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Modification : uniquement le propriétaire (RG1). */
    public function update(User $user, Item $item): bool
    {
        return $this->owns($user, $item);
    }

    /** Suppression : uniquement le propriétaire (RG1). */
    public function delete(User $user, Item $item): bool
    {
        return $this->owns($user, $item);
    }

    private function owns(User $user, Item $item): bool
    {
        return $user->id === $item->owner_id;
    }
}
