<?php

namespace App\Modules\Chamados\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtendimentoRequest extends FormRequest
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
        $chamado = $this->route('chamado');

        return [
            'definicao_problema_id' => [
                'required',
                'integer',
                Rule::exists('definicoes_problemas', 'id')->where(
                    fn ($query) => $query->where('area_id', $chamado?->area_id),
                ),
            ],
            'descricao_situacao' => ['required', 'string', 'max:5000'],
            'descricao_problema' => ['required', 'string', 'max:5000'],
            'materiais' => ['nullable', 'array'],
            'materiais.*' => ['nullable', 'numeric', 'min:0', 'max:999999'],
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
            'definicao_problema_id.exists' => 'A definição do problema selecionada não pertence à área do chamado.',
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
            'definicao_problema_id' => 'definição do problema',
            'descricao_situacao' => 'descrição da situação',
            'descricao_problema' => 'descrição do problema',
            'materiais' => 'materiais',
        ];
    }
}
