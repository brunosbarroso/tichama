<?php

namespace App\Modules\Chamados\Http\Requests;

use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChamadoIniciarAtendimentoRequest extends FormRequest
{
    /**
     * Somente quem pode colocar o chamado em atendimento.
     */
    public function authorize(): bool
    {
        $chamado = $this->route('chamado');

        return $chamado instanceof Chamado
            && $this->user()?->podeIniciarAtendimentoEm($chamado) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Chamado $chamado */
        $chamado = $this->route('chamado');

        if (! $this->user()?->deveDesignarTecnicoAoIniciar()) {
            return [];
        }

        return [
            'tecnico_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($chamado): void {
                    $tecnico = User::find((int) $value);

                    if (! $tecnico?->isTecnico() || (int) $tecnico->area_id !== (int) $chamado->area_id) {
                        $fail('Selecione um técnico vinculado à área '.$chamado->area?->nome.'.');
                    }
                },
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
            'tecnico_id' => 'técnico designado',
        ];
    }
}
