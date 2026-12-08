<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommuneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('admin');
    }

    public function rules(): array
    {
        $id = $this->route('commune')?->id;

        return [
            'code' => ['required', 'string', 'max:10', "unique:communes,code,{$id}"],
            'nom_fr' => ['required', 'string', 'max:120'],
            'nom_ar' => ['nullable', 'string', 'max:120'],
            'wilaya' => ['required', 'string', 'max:100'],
            'daira' => ['nullable', 'string', 'max:100'],
        ];
    }
}
