<?php

namespace App\Modules\Chamados\Models;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Checklist\Models\Checklist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
    'tecnico_id',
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
        'em_andamento' => 'Em atendimento',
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
     * Técnico designado para o atendimento do chamado.
     */
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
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
<<<<<<< HEAD
     * Filtra os chamados que o usuário pode visualizar.
     */
    public function scopeVisiveisPara(Builder $query, User $user): Builder
    {
        if ($user->temVisaoRestritaPorAreas()) {
            return $query->whereIn('area_id', $user->areasSupervisionadasIds());
        }

        if ($user->temVisaoRestritaDeChamados()) {
            $unidades = $user->unidadesVisiveisIds();

            return $query->where(function (Builder $query) use ($user, $unidades): void {
                $query->where('user_id', $user->id);

                if ($unidades !== []) {
                    $query->orWhereIn('unidade_id', $unidades);
                }
            });
        }

        return $query;
    }

    /**
     * Indica se o usuário pode registrar o atendimento final e concluir o chamado.
     */
    public function podeSerAtendidoPor(User $user): bool
    {
        if ($this->status !== 'em_andamento') {
            return false;
        }

        if (! $user->isTecnico() || $user->area_id === null) {
            return false;
        }

        if (! $user->podeAcessarItem('chamados') && ! $user->podeAcessarItem('atendimentos')) {
            return false;
        }

        if ((int) $user->area_id !== (int) $this->area_id) {
            return false;
        }

        return $this->tecnico_id === null || (int) $this->tecnico_id === (int) $user->id;
=======
     * Restringe a consulta aos chamados que o usuário pode visualizar.
     */
    public function scopeVisiveisPara(Builder $query, User $user): Builder
    {
        $visaoRestrita = $user->temVisaoRestritaDeChamados();
        $visaoSupervisionada = $user->temVisaoSupervisionadaDeChamados();

        if (! $visaoRestrita && ! $visaoSupervisionada) {
            return $query;
        }

        $unidades = $visaoRestrita ? $user->unidadesVisiveisIds() : [];
        $areas = $visaoSupervisionada ? $user->areasSupervisionadasIds() : [];

        return $query->where(function (Builder $query) use ($user, $unidades, $areas) {
            $query->where('user_id', $user->id);

            if ($unidades !== []) {
                $query->orWhereIn('unidade_id', $unidades);
            }

            if ($areas !== []) {
                $query->orWhereIn('area_id', $areas);
            }
        });
    }

    /**
     * Indica se o usuário pode atender este chamado.
     */
    public function podeSerAtendidoPor(User $user): bool
    {
        if ($this->status === 'cancelado') {
            return false;
        }

        return $user->isTecnico()
            && $user->area_id !== null
            && (int) $user->area_id === (int) $this->area_id;
>>>>>>> 615a019 (Melhorias)
    }

    /**
     * Indica se o usuário pode alterar o fluxo do chamado (iniciar/cancelar).
     * Permitido ao solicitante, a administradores e a técnicos da área.
     */
    public function podeGerenciarPor(User $user): bool
    {
        if ((int) $this->user_id === (int) $user->id) {
            return true;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        return $user->isTecnico()
            && $user->area_id !== null
            && (int) $user->area_id === (int) $this->area_id;
    }

    /**
     * Indica se o usuário pode registrar interações no histórico deste chamado.
     * Permitido a supervisores das áreas atribuídas e a administradores.
     */
    public function podeReceberInteracaoDe(User $user): bool
    {
        if (! $user->podeVisualizarChamado($this)) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        return $user->isSupervisor() && $user->supervisionaArea($this->area_id);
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
