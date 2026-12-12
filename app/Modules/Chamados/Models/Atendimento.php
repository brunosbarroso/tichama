<?php

namespace App\Modules\Chamados\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'chamado_id',
    'tecnico_id',
    'definicao_problema_id',
    'descricao_situacao',
    'descricao_problema',
])]
class Atendimento extends Model
{
    protected $table = 'atendimentos';

    /**
     * Chamado atendido.
     */
    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    /**
     * Técnico responsável pelo atendimento.
     */
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    /**
     * Definição do problema registrada no atendimento.
     */
    public function definicaoProblema(): BelongsTo
    {
        return $this->belongsTo(DefinicaoProblema::class);
    }

    /**
     * Materiais utilizados no atendimento.
     */
    public function materiais(): BelongsToMany
    {
        return $this->belongsToMany(Material::class)
            ->withPivot('quantidade');
    }
}
