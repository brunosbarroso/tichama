<?php

namespace App\Modules\Chamados\Models;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'area_id',
    'tipo_ativo_id',
    'unidade_id',
    'setor_id',
    'descricao',
    'propriedade',
    'data_garantia',
])]
class Ativo extends Model
{
    public const PROPRIEDADES = [
        'proprio' => 'Próprio',
        'alugado' => 'Alugado',
    ];

    protected $table = 'ativos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_garantia' => 'date',
        ];
    }

    /**
     * Área responsável pelo ativo.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Tipo do ativo.
     */
    public function tipoAtivo(): BelongsTo
    {
        return $this->belongsTo(TipoAtivo::class);
    }

    /**
     * Unidade onde o ativo está instalado.
     */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Setor onde o ativo está instalado.
     */
    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    /**
     * Chamados vinculados ao ativo.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * Rótulo legível da propriedade.
     */
    public function propriedadeLabel(): string
    {
        return self::PROPRIEDADES[$this->propriedade] ?? $this->propriedade;
    }
}
