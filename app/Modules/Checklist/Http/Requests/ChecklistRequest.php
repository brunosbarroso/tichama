<?php

namespace App\Modules\Checklist\Http\Requests;

use App\Modules\Checklist\Models\Checklist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChecklistRequest extends FormRequest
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
        $criando = $this->isMethod('post');

        return [
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'tipo_checklist_id' => ['required', 'integer', Rule::exists('tipos_checklists', 'id')],
            'unidade_id' => ['required', 'integer', Rule::exists('unidades', 'id')],
            'setor_id' => [
                'required',
                'integer',
                Rule::exists('setores', 'id')->where(
                    fn ($query) => $query->where('unidade_id', $this->input('unidade_id')),
                ),
            ],
            'titulo' => ['required', 'string', 'max:150'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(array_keys(Checklist::STATUSES))],
            'data_fim' => ['nullable', 'date'],
            'itens' => $criando ? ['required', 'array', 'min:1'] : ['sometimes', 'array'],
            'itens.*' => ['required', 'string', 'max:255'],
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
            'tipo_checklist_id' => 'tipo de checklist',
            'unidade_id' => 'unidade',
            'setor_id' => 'setor',
            'titulo' => 'título',
            'descricao' => 'descrição',
            'status' => 'status',
            'data_fim' => 'data fim',
            'itens' => 'itens',
            'itens.*' => 'item',
        ];
    }
}
