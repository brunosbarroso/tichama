<?php

namespace App\Modules\Chamados\Models;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Checklist\Models\Checklist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'area_id',
    'unidade_id',
    'setor_id',
    'ativo_id',
    'definicao_problema_id',
    'titulo',
    'descricao',
    'prioridade',
    'status',
])]
class Chamado extends Model
{
    public const PRIORIDADES = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
    ];

    public const STATUSES = [
        'aberto' => 'Aberto',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
    ];

    protected $table = 'chamados';

    /**
     * Usuário que abriu o chamado.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Área responsável pelo atendimento.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Unidade onde o chamado foi aberto.
     */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Setor onde o chamado foi aberto.
     */
    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    /**
     * Ativo relacionado ao chamado.
     */
    public function ativo(): BelongsTo
    {
        return $this->belongsTo(Ativo::class);
    }

    /**
     * Tipo/definição do problema informado na abertura.
     */
    public function definicaoProblema(): BelongsTo
    {
        return $this->belongsTo(DefinicaoProblema::class);
    }

    /**
     * Histórico de eventos do chamado.
     */
    public function historicos(): HasMany
    {
        return $this->hasMany(ChamadoHistorico::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Atendimento registrado para o chamado.
     */
    public function atendimento(): HasOne
    {
        return $this->hasOne(Atendimento::class);
    }

    /**
     * Checklists vinculados ao chamado.
     */
    public function checklists(): BelongsToMany
    {
        return $this->belongsToMany(Checklist::class)->withTimestamps();
    }

    /**
     * Indica se o usuário pode atender este chamado.
     */
    public function podeSerAtendidoPor(User $user): bool
    {
        return $user->isTecnico()
            && $user->area_id !== null
            && (int) $user->area_id === (int) $this->area_id;
    }

    /**
     * Rótulo legível da prioridade.
     */
    public function prioridadeLabel(): string
    {
        return self::PRIORIDADES[$this->prioridade] ?? $this->prioridade;
    }

    /**
     * Rótulo legível do status.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
