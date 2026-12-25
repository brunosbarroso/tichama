<?php

namespace App\Modules\Chamados\Http\Requests;

use App\Modules\Chamados\Models\Chamado;
use Illuminate\Foundation\Http\FormRequest;

class ChamadoInteracaoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $chamado = $this->route('chamado');
        $user = $this->user();

        return $chamado instanceof Chamado
            && $user !== null
            && $user->podeInteragirNoChamado($chamado);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string', 'max:2000'],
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
            'descricao' => 'descrição da interação',
        ];
    }
}
