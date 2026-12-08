<?php

namespace App\Http\Requests;

use App\Models\TypePiece;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTypePieceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('admin');
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:type_pieces,code'],
            'libelle' => ['required', 'string', 'max:255'],
            'concerne' => ['required', Rule::in(array_keys(TypePiece::CONCERNES))],
            'obligatoire' => ['boolean'],
            'est_actif' => ['boolean'],
        ];
    }
}
