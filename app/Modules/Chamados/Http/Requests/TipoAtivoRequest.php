<?php

namespace App\Modules\Chamados\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoAtivoRequest extends FormRequest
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
            'nome' => [
                'required',
                'string',
                'max:120',
                Rule::unique('tipos_ativos', 'nome')
                    ->where(fn ($query) => $query->where('area_id', $this->input('area_id')))
                    ->ignore($this->route('tipoAtivo')),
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
            'area_id' => 'área',
            'nome' => 'nome do tipo de ativo',
        ];
    }
}
