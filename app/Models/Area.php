<?php

namespace App\Models;

use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'slug'])]
class Area extends Model
{
    protected $table = 'areas';

    /**
     * Chamados direcionados para esta área.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * Ativos vinculados a esta área.
     */
    public function ativos(): HasMany
    {
        return $this->hasMany(Ativo::class);
    }

    /**
     * Tipos de ativo cadastrados para esta área.
     */
    public function tiposAtivos(): HasMany
    {
        return $this->hasMany(TipoAtivo::class);
    }

    /**
     * Definições de problema cadastradas para esta área.
     */
    public function definicoesProblemas(): HasMany
    {
        return $this->hasMany(DefinicaoProblema::class);
    }

    /**
     * Técnicos vinculados a esta área.
     */
    public function tecnicos(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
<<<<<<< HEAD
     * Supervisores atribuídos a esta área.
=======
     * Supervisores responsáveis por acompanhar os chamados desta área.
>>>>>>> 615a019 (Melhorias)
     */
    public function supervisores(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'area_user')->withTimestamps();
    }
}
