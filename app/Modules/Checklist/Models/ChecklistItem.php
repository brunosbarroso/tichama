<?php

namespace App\Modules\Checklist\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['checklist_id', 'descricao', 'concluido', 'status', 'observacao', 'ordem'])]
class ChecklistItem extends Model
{
    public const STATUSES = [
        'pendente' => 'Pendente',
        'em_execucao' => 'Em execução',
        'alerta' => 'Alerta',
        'concluido' => 'Concluído',
    ];

    protected $table = 'checklist_itens';

    protected static function booted(): void
    {
        static::deleting(function (self $item): void {
            $item->anexos()->each(function (ChecklistAnexo $anexo): void {
                if ($anexo->caminho && Storage::disk('local')->exists($anexo->caminho)) {
                    Storage::disk('local')->delete($anexo->caminho);
                }
            });
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'concluido' => 'boolean',
            'ordem' => 'integer',
        ];
    }

    /**
     * Checklist ao qual o item pertence.
     */
    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    /**
     * Fotos e arquivos vinculados a este item.
     */
    public function anexos(): HasMany
    {
        return $this->hasMany(ChecklistAnexo::class, 'checklist_item_id')->latest('id');
    }
}
