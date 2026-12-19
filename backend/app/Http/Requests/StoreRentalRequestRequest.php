<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US6 / EF5 – envoi d'une demande de location.
 *
 * RG2 : un utilisateur ne peut pas louer son propre objet.
 * RG3 : la date de fin doit être postérieure ou égale à la date de début ;
 *       les dates passées sont refusées.
 *
 * RG4 (chevauchement) est vérifié en base dans RentalRequestController.
 */
class StoreRentalRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        // RG2 : propriétaire ≠ locataire.
        return $this->user() !== null
            && $item !== null
            && $item->owner_id !== $this->user()->id
            && $item->status === 'published';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Les dates passées sont refusées : choisissez une date à partir d\'aujourd\'hui.',
            'end_date.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début (RG3).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
        ];
    }
}
