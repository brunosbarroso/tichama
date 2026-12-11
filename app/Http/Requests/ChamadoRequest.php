<?php

namespace App\Http\Requests;

use App\Models\Chamado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChamadoRequest extends FormRequest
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
            'unidade_id' => ['required', 'integer', Rule::exists('unidades', 'id')],
            'setor_id' => [
                'required',
                'integer',
                Rule::exists('setores', 'id')->where(
                    fn ($query) => $query->where('unidade_id', $this->input('unidade_id')),
                ),
            ],
            'ativo_id' => [
                'nullable',
                'integer',
                Rule::exists('ativos', 'id')->where(
                    fn ($query) => $query->where('area_id', $this->input('area_id')),
                ),
            ],
            'definicao_problema_id' => [
                'required',
                'integer',
                Rule::exists('definicoes_problemas', 'id')->where(
                    fn ($query) => $query->where('area_id', $this->input('area_id')),
                ),
            ],
            'titulo' => ['required', 'string', 'max:150'],
            'descricao' => ['required', 'string', 'max:5000'],
            'prioridade' => ['required', Rule::in(array_keys(Chamado::PRIORIDADES))],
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
            'ativo_id.exists' => 'O ativo selecionado não pertence à área escolhida.',
            'definicao_problema_id.exists' => 'A definição do problema selecionada não pertence à área escolhida.',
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
            'unidade_id' => 'unidade',
            'setor_id' => 'setor',
            'ativo_id' => 'ativo',
            'definicao_problema_id' => 'tipo do problema',
            'titulo' => 'título',
            'descricao' => 'descrição',
            'prioridade' => 'prioridade',
        ];
    }
}
