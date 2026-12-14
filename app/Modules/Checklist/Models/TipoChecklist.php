<?php

namespace App\Modules\Checklist\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class TipoChecklist extends Model
{
    protected $table = 'tipos_checklists';

    /**
     * Checklists classificados neste tipo.
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class);
    }
}
