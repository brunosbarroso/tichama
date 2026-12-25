<?php

namespace App\Modules\Chamados\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['chamado_id', 'user_id', 'tipo', 'descricao'])]
class ChamadoHistorico extends Model
{
    public const TIPOS = [
        'abertura' => 'Abertura',
        'inicio' => 'Em atendimento',
        'tecnico' => 'Técnico',
<<<<<<< HEAD
        'supervisor' => 'Supervisor',
=======
        'status' => 'Status',
>>>>>>> 615a019 (Melhorias)
        'interacao' => 'Interação',
    ];

    protected $table = 'chamado_historicos';

    /**
     * Chamado ao qual o histórico pertence.
     */
    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    /**
     * Usuário responsável pelo registro do histórico.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Rótulo legível do tipo do histórico.
     */
    public function tipoLabel(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }
}
