<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * CDC 5.2 / US4 – modification de sa propre annonce.
 * RG1 + ENF2 : refusé côté serveur si l'annonce n'appartient pas à l'utilisateur.
 */
class UpdateItemRequest extends StoreItemRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        return $this->user() !== null
            && $item !== null
            && $this->user()->can('update', $item);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        // En modification, les photos sont optionnelles (on garde les existantes).
        $rules['photos'] = ['nullable', 'array', 'max:5'];

        return $rules;
    }
}
