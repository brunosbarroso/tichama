<?php

namespace App\Modules\Chamados\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nome', 'unidade_medida', 'descricao'])]
class Material extends Model
{
    protected $table = 'materiais';

    /**
     * Atendimentos que utilizaram este material.
     */
    public function atendimentos(): BelongsToMany
    {
        return $this->belongsToMany(Atendimento::class)
            ->withPivot('quantidade');
    }

    /**
     * Tipos de ativo para os quais este material é recomendado.
     */
    public function tiposAtivos(): BelongsToMany
    {
        return $this->belongsToMany(TipoAtivo::class);
    }
}
