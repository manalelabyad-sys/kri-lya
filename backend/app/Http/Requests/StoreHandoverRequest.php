<?php

namespace App\Http\Requests;

use App\Models\RentalRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sprint 4 – procès-verbal d'état des lieux (remise OU retour).
 *
 * ENF3 : champs et images contrôlés côté serveur (type + taille).
 * La check-list doit être renseignée : chaque pièce et l'état de
 * l'objet sont cochés avant la remise comme avant le retour.
 */
class StoreHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rental = $this->route('rental');
        $user = $this->user();

        // Seules les deux parties de la location peuvent constater.
        return $user !== null
            && $rental instanceof RentalRequest
            && in_array($user->id, [$rental->tenant_id, $rental->owner_id], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rental = $this->route('rental');
        $item = $rental?->item;

        return [
            'type' => ['required', Rule::in(['pickup', 'return'])],

            // Check-list : chaque pièce / chaque point d'état.
            'checklist' => ['required', 'array', 'min:1', 'max:50'],
            'checklist.*.label' => ['required', 'string', 'max:150'],
            'checklist.*.checked' => ['required', 'boolean'],

            // Preuves photo obligatoires (ENF3).
            'photos' => ['required', 'array', 'min:1', 'max:6'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'notes' => ['nullable', 'string', 'max:2000'],

            // Remise : espèces reçues (plafonnées par la caution de l'annonce).
            'deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:' . (float) ($item->deposit_amount ?? 0)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'Type de constat invalide : remise ou retour uniquement.',
            'checklist.required' => 'La liste de contrôle est obligatoire : cochez chaque pièce et l\'état de l\'objet.',
            'checklist.min' => 'La liste de contrôle doit contenir au moins un élément.',
            'checklist.*.label' => 'Chaque ligne de la liste de contrôle doit avoir un intitulé.',
            'checklist.*.checked' => 'Chaque ligne doit être cochée ou non cochée.',
            'photos.required' => 'Ajoutez au moins une photo : c\'est la preuve de l\'état des lieux.',
            'photos.*.image' => 'Chaque photo doit être une image.',
            'photos.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
            'deposit_amount.max' => 'La caution ne peut pas dépasser le montant déclaré dans l\'annonce.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'type de constat',
            'checklist' => 'liste de contrôle',
            'photos' => 'photos',
            'deposit_amount' => 'caution remise',
        ];
    }
}
