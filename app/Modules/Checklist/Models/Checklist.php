<?php

namespace App\Modules\Checklist\Models;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'area_id',
    'tipo_checklist_id',
    'unidade_id',
    'setor_id',
    'titulo',
    'descricao',
    'status',
])]
class Checklist extends Model
{
    public const STATUSES = [
        'aberto' => 'Aberto',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
    ];

    protected $table = 'checklists';

    /**
     * Usuário que criou o checklist.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Área responsável pelo checklist.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Tipo do checklist.
     */
    public function tipoChecklist(): BelongsTo
    {
        return $this->belongsTo(TipoChecklist::class);
    }

    /**
     * Unidade onde o checklist será executado.
     */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Setor onde o checklist será executado.
     */
    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    /**
     * Itens de verificação do checklist.
     */
    public function itens(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)
            ->orderBy('ordem')
            ->orderBy('id');
    }

    /**
     * Chamados vinculados ao checklist.
     */
    public function chamados(): BelongsToMany
    {
        return $this->belongsToMany(Chamado::class)->withTimestamps();
    }

    /**
     * Quantidade de itens concluídos.
     */
    public function itensConcluidos(): int
    {
        return $this->itens->where('concluido', true)->count();
    }

    /**
     * Percentual de conclusão do checklist.
     */
    public function progresso(): int
    {
        $total = $this->itens->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round(($this->itensConcluidos() / $total) * 100);
    }

    /**
     * Rótulo legível do status.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
