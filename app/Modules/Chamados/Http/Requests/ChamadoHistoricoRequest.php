<?php

namespace App\Modules\Chamados\Http\Requests;

use App\Modules\Chamados\Models\Chamado;
use Illuminate\Foundation\Http\FormRequest;

class ChamadoHistoricoRequest extends FormRequest
{
    /**
     * Somente usuários habilitados podem interagir com chamados em atendimento.
     */
    public function authorize(): bool
    {
        $chamado = $this->route('chamado');

        return $chamado instanceof Chamado
            && $this->user()?->podeRegistrarHistoricoEm($chamado) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string', 'max:255'],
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
            'descricao' => 'interação',
        ];
    }
}
