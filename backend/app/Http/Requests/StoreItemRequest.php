<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * CDC 5.2 – création d'une annonce.
 * ENF3 : contrôle des champs saisis et des images téléversées (type + taille).
 */
class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        // ENF2 : contrôle serveur — utilisateur authentifié uniquement.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Obligatoires (CDC 5.2)
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'price_per_day' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'city' => ['required', 'string', 'max:100'],

            // Catégorie (liste définie)
            'category_id' => ['required', 'exists:categories,id'],

            // Photos : une ou plusieurs, format et taille vérifiés
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Période de disponibilité (RG3 : fin >= début)
            'available_from' => ['nullable', 'date'],
            'available_to' => ['nullable', 'date', 'after_or_equal:available_from'],

            // Détails
            'address' => ['nullable', 'string', 'max:255'],
            'conditions' => ['nullable', 'string', 'max:3000'],
            'apparent_state' => ['nullable', 'string', 'max:3000'],
            'accessories' => ['nullable', 'array', 'max:30'],
            'accessories.*' => ['string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,published'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.min' => 'Ajoutez au moins une photo.',
            'photos.max' => 'Vous pouvez ajouter jusqu\'à 5 photos.',
            'photos.*.image' => 'Chaque photo doit être une image.',
            'photos.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
            'available_to.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ];
    }
}
