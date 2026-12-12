<?php

namespace App\Models;

use App\Modules\Chamados\Models\Atendimento;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'celular', 'password', 'area_id', 'unidade_id', 'setor_id', 'modulos'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'modulos' => 'array',
        ];
    }

    /**
     * Chamados abertos pelo usuário.
     */
    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * Checklists criados pelo usuário.
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class);
    }

    /**
     * Área à qual o técnico está vinculado.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Unidade em que o usuário trabalha.
     */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Setor em que o usuário trabalha.
     */
    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    /**
     * Unidades cujos chamados o usuário pode visualizar.
     */
    public function unidadesVisualizaveis(): BelongsToMany
    {
        return $this->belongsToMany(Unidade::class)->withTimestamps();
    }

    /**
     * Atendimentos realizados pelo técnico.
     */
    public function atendimentos(): HasMany
    {
        return $this->hasMany(Atendimento::class, 'tecnico_id');
    }

    /**
     * Indica se o usuário possui o perfil de técnico.
     */
    public function isTecnico(): bool
    {
        return $this->hasRole('tecnico');
    }

    /**
     * Indica se o usuário pode abrir chamados para qualquer unidade/setor.
     * Técnicos, admins e super admins não ficam restritos ao próprio cadastro.
     */
    public function podeAbrirChamadoParaQualquerUnidade(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'tecnico']);
    }

    /**
     * Indica se o usuário só pode abrir chamados para a própria unidade/setor.
     */
    public function temAberturaDeChamadoRestrita(): bool
    {
        return $this->hasRole('usuario') && ! $this->podeAbrirChamadoParaQualquerUnidade();
    }

    /**
     * Indica se a visualização de chamados está limitada às unidades marcadas.
     */
    public function temVisaoRestritaDeChamados(): bool
    {
        return $this->hasRole('usuario') && ! $this->podeAbrirChamadoParaQualquerUnidade();
    }

    /**
     * IDs das unidades cujos chamados o usuário pode visualizar.
     *
     * Retorna [] quando o usuário não tem restrição (visualiza todas).
     * Sem unidades marcadas, o usuário vê apenas a própria unidade.
     *
     * @return array<int, int>
     */
    public function unidadesVisiveisIds(): array
    {
        if (! $this->temVisaoRestritaDeChamados()) {
            return [];
        }

        $ids = $this->unidadesVisualizaveis()
            ->pluck('unidades.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($ids === [] && $this->unidade_id !== null) {
            return [(int) $this->unidade_id];
        }

        return $ids;
    }

    /**
     * Indica se o usuário pode visualizar o chamado informado.
     */
    public function podeVisualizarChamado(Chamado $chamado): bool
    {
        if (! $this->temVisaoRestritaDeChamados()) {
            return true;
        }

        if ((int) $chamado->user_id === (int) $this->id) {
            return true;
        }

        return in_array((int) $chamado->unidade_id, $this->unidadesVisiveisIds(), true);
    }

    /**
     * Módulos que o usuário pode acessar.
     *
     * Quando o campo "Módulos permitidos" está preenchido, ele prevalece sobre
     * os papéis. Sem módulos explícitos, vale o mapeamento por papéis. Usuários
     * sem nenhum papel recebem acesso a todos os módulos, preservando o
     * comportamento de instalações recém-criadas.
     *
     * @return array<string, array<string, mixed>>
     */
    public function modulosPermitidos(): array
    {
        $modulos = config('modules', []);
        $modulosExplicitos = $this->modulos;

        if (is_array($modulosExplicitos) && $modulosExplicitos !== []) {
            return array_intersect_key($modulos, array_flip($modulosExplicitos));
        }

        if ($this->getRoleNames()->isEmpty()) {
            return $modulos;
        }

        return array_filter(
            $modulos,
            fn (array $modulo): bool => $this->hasAnyRole($modulo['roles'] ?? []),
        );
    }

    /**
     * Indica se o usuário pode acessar o módulo informado.
     */
    public function podeAcessarModulo(string $modulo): bool
    {
        return array_key_exists($modulo, $this->modulosPermitidos());
    }

    /**
     * Define quais usuários podem acessar o painel administrativo.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'panel_user']);
    }
}
