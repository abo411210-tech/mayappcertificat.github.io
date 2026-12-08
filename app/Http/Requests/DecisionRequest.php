<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('chef_service');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:validee,rejetee'],
            'motif' => ['required', 'string', 'min:10', 'max:2000'], // décision toujours motivée
        ];
    }
}
