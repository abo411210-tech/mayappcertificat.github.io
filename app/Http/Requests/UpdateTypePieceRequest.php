<?php

namespace App\Http\Requests;

use App\Models\TypePiece;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTypePieceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('admin');
    }

    public function rules(): array
    {
        $id = $this->route('typePiece')?->id;

        return [
            'code' => ['required', 'string', 'max:50', "unique:type_pieces,code,{$id}"],
            'libelle' => ['required', 'string', 'max:255'],
            'concerne' => ['required', Rule::in(array_keys(TypePiece::CONCERNES))],
            'obligatoire' => ['boolean'],
            'est_actif' => ['boolean'],
        ];
    }
}
