<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('admin');
    }

    public function rules(): array
    {
        $id = $this->route('user')?->id;

        return [
            'role_id' => ['required', 'exists:roles,id'],
            'commune_id' => ['nullable', 'exists:communes,id'],
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', "unique:users,email,{$id}"],
            'telephone' => ['nullable', 'regex:/^(\+213|0)[5-7][0-9]{8}$/'],
            'nin' => ['nullable', 'digits:18', "unique:users,nin,{$id}"],
            'password' => [$id ? 'nullable' : 'required', Password::min(10)->mixedCase()->numbers()],
            'est_actif' => ['boolean'],
        ];
    }
}
