<?php

namespace App\Modules\Checklist\Models;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id',
    'area_id',
    'tipo_checklist_id',
    'unidade_id',
    'setor_id',
    'titulo',
    'descricao',
    'status',
    'data_fim',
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_fim' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $checklist): void {
            $checklist->anexos()->each(function (ChecklistAnexo $anexo): void {
                if ($anexo->caminho && Storage::disk('local')->exists($anexo->caminho)) {
                    Storage::disk('local')->delete($anexo->caminho);
                }
            });
        });
    }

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
     * Todos os anexos do checklist (gerais e de itens).
     */
    public function anexos(): HasMany
    {
        return $this->hasMany(ChecklistAnexo::class)->latest('id');
    }

    /**
     * Anexos vinculados diretamente ao contexto geral do checklist.
     */
    public function anexosGerais(): HasMany
    {
        return $this->hasMany(ChecklistAnexo::class)
            ->whereNull('checklist_item_id')
            ->latest('id');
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

    /**
     * Restringe a consulta aos checklists que o usuário pode visualizar.
     */
    public function scopeVisiveisPara(Builder $query, User $user): Builder
    {
        if (! $user->temVisaoRestrita()) {
            return $query;
        }

        $unidades = $user->unidadesVisiveisIds();

        return $query->where(function (Builder $query) use ($user, $unidades) {
            $query->where('user_id', $user->id);

            if ($unidades !== []) {
                $query->orWhereIn('unidade_id', $unidades);
            }
        });
    }

    /**
     * Indica se o checklist está cancelado e não pode mais ser alterado.
     */
    public function estaCancelado(): bool
    {
        return $this->status === 'cancelado';
    }

    /**
     * Atualiza o status do checklist conforme o estado atual dos seus itens.
     */
    public function sincronizarStatusPelosItens(): void
    {
        // Checklists cancelados permanecem cancelados até uma reabertura explícita.
        if ($this->estaCancelado()) {
            return;
        }

        $total = $this->itens()->count();
        $concluidos = $this->itens()->where('concluido', true)->count();
        $marcados = $this->itens()
            ->where(function ($query) {
                $query->where('concluido', true)
                    ->orWhere('status', '!=', 'pendente');
            })
            ->count();

        if ($total > 0 && $concluidos === $total) {
            $novoStatus = 'concluido';
        } elseif ($marcados > 0) {
            $novoStatus = 'em_andamento';
        } else {
            $novoStatus = 'aberto';
        }

        if ($this->status !== $novoStatus) {
            $this->update(['status' => $novoStatus]);
        }
    }
}
