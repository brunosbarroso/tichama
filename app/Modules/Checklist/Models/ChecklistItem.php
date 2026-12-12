<?php

namespace App\Modules\Checklist\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['checklist_id', 'descricao', 'concluido', 'ordem'])]
class ChecklistItem extends Model
{
    protected $table = 'checklist_itens';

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
}
