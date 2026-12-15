<?php

namespace App\Modules\Checklist\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'checklist_id',
    'checklist_item_id',
    'user_id',
    'nome_original',
    'caminho',
    'mime_type',
    'tamanho',
])]
class ChecklistAnexo extends Model
{
    public const IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    protected $table = 'checklist_anexos';

    /**
     * @var list<string>
     */
    protected $appends = ['url', 'eh_imagem'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tamanho' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (self $anexo): void {
            if ($anexo->caminho && Storage::disk('local')->exists($anexo->caminho)) {
                Storage::disk('local')->delete($anexo->caminho);
            }
        });
    }

    /**
     * Checklist ao qual o anexo pertence.
     */
    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    /**
     * Item ao qual o anexo pertence (quando não é um anexo geral do checklist).
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id');
    }

    /**
     * Usuário que enviou o anexo.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * URL autenticada para visualização ou download do anexo.
     */
    public function getUrlAttribute(): string
    {
        return route('checklists.anexos.show', [$this->checklist_id, $this->id], false);
    }

    /**
     * Indica se o anexo é uma imagem segura para visualização inline.
     */
    public function getEhImagemAttribute(): bool
    {
        return in_array($this->mime_type, self::IMAGE_MIMES, true);
    }
}
