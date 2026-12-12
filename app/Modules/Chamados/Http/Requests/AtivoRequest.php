<?php

namespace App\Modules\Chamados\Http\Requests;

use App\Modules\Chamados\Models\Ativo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtivoRequest extends FormRequest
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
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'tipo_ativo_id' => [
                'required',
                'integer',
                Rule::exists('tipos_ativos', 'id')->where(
                    fn ($query) => $query->where('area_id', $this->input('area_id')),
                ),
            ],
            'unidade_id' => ['required', 'integer', Rule::exists('unidades', 'id')],
            'setor_id' => [
                'required',
                'integer',
                Rule::exists('setores', 'id')->where(
                    fn ($query) => $query->where('unidade_id', $this->input('unidade_id')),
                ),
            ],
            'descricao' => ['required', 'string', 'max:2000'],
            'propriedade' => ['required', Rule::in(array_keys(Ativo::PROPRIEDADES))],
            'data_garantia' => ['nullable', 'date'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'setor_id.exists' => 'O setor selecionado não pertence à unidade escolhida.',
            'tipo_ativo_id.exists' => 'O tipo de ativo selecionado não pertence à área escolhida.',
            'propriedade.in' => 'A propriedade deve ser Próprio ou Alugado.',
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
            'area_id' => 'área',
            'tipo_ativo_id' => 'tipo do ativo',
            'unidade_id' => 'unidade',
            'setor_id' => 'setor',
            'descricao' => 'descrição',
            'propriedade' => 'propriedade',
            'data_garantia' => 'data da garantia',
        ];
    }
}
