<?php

namespace App\Modules\Chamados\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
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
            'nome' => [
                'required',
                'string',
                'max:120',
                Rule::unique('materiais', 'nome')->ignore($this->route('material')),
            ],
            'unidade_medida' => ['required', 'string', 'max:20'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'tipos_ativos' => ['nullable', 'array'],
            'tipos_ativos.*' => ['integer', Rule::exists('tipos_ativos', 'id')],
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
            'nome' => 'nome do material',
            'unidade_medida' => 'unidade de medida',
            'descricao' => 'descrição',
            'tipos_ativos' => 'tipos de ativo',
            'tipos_ativos.*' => 'tipo de ativo',
        ];
    }
}
