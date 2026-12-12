<?php

namespace App\Modules\Chamados\Models;

use App\Models\Area;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['area_id', 'nome'])]
class DefinicaoProblema extends Model
{
    protected $table = 'definicoes_problemas';

    /**
     * Área à qual a definição pertence.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Atendimentos que utilizaram esta definição.
     */
    public function atendimentos(): HasMany
    {
        return $this->hasMany(Atendimento::class);
    }

    /**
     * Chamados abertos com esta definição.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }
}
