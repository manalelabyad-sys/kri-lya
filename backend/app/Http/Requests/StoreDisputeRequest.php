<?php

namespace App\Http\Requests;

use App\Models\RentalRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sprint 4 – ouverture d'une contestation (litige), CDC 6.1 / RG6.
 *
 * Fenêtre : pendant la location, ou 48 h après la confirmation
 * du retour (l'inspection ne doit pas rester ouverte éternellement).
 */
class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rental = $this->route('rental');
        $user = $this->user();

        return $user !== null
            && $rental instanceof RentalRequest
            && in_array($user->id, [$rental->tenant_id, $rental->owner_id], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in([
                'missing_part', 'damaged', 'not_returned', 'other',
            ])],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Choisissez le motif de la contestation.',
            'reason.in' => 'Motif invalide.',
            'description.required' => 'Décrivez le problème (10 caractères minimum).',
            'description.min' => 'Décrivez le problème en au moins 10 caractères.',
            'photos.*.image' => 'Chaque photo doit être une image.',
            'photos.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => 'motif',
            'description' => 'description',
            'photos' => 'photos',
        ];
    }
}
