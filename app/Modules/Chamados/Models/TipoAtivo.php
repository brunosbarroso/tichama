<?php

namespace App\Modules\Chamados\Models;

use App\Models\Area;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['area_id', 'nome'])]
class TipoAtivo extends Model
{
    protected $table = 'tipos_ativos';

    /**
     * Área à qual o tipo de ativo pertence.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Ativos classificados neste tipo.
     */
    public function ativos(): HasMany
    {
        return $this->hasMany(Ativo::class);
    }

    /**
     * Materiais recomendados para este tipo de ativo.
     */
    public function materiais(): BelongsToMany
    {
        return $this->belongsToMany(Material::class);
    }
}
