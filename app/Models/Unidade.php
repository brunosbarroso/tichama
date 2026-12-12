<?php

namespace App\Models;

use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class Unidade extends Model
{
    protected $table = 'unidades';

    /**
     * Setores pertencentes à unidade.
     */
    public function setores(): HasMany
    {
        return $this->hasMany(Setor::class);
    }

    /**
     * Chamados abertos para esta unidade.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * Ativos instalados nesta unidade.
     */
    public function ativos(): HasMany
    {
        return $this->hasMany(Ativo::class);
    }

    /**
     * Usuários vinculados a esta unidade.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Usuários que podem visualizar chamados desta unidade.
     */
    public function usuariosVisualizadores(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
