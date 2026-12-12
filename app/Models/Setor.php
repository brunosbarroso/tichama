<?php

namespace App\Models;

use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unidade_id', 'nome'])]
class Setor extends Model
{
    protected $table = 'setores';

    /**
     * Unidade à qual o setor pertence.
     */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Chamados abertos para este setor.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * Ativos instalados neste setor.
     */
    public function ativos(): HasMany
    {
        return $this->hasMany(Ativo::class);
    }

    /**
     * Usuários vinculados a este setor.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
