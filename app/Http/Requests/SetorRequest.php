<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'unidade_id' => ['required', 'integer', Rule::exists('unidades', 'id')],
            'nome' => [
                'required',
                'string',
                'max:120',
                Rule::unique('setores', 'nome')
                    ->where(fn ($query) => $query->where('unidade_id', $this->input('unidade_id')))
                    ->ignore($this->route('setor')),
            ],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'unidade_id' => 'unidade',
            'nome' => 'nome do setor',
        ];
    }
}
