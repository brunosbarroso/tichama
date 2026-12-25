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

#[Fillable(['name', 'username', 'email', 'celular', 'password', 'area_id', 'unidade_id', 'setor_id', 'acessos'])]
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
            'acessos' => 'array',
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
<<<<<<< HEAD
     * Áreas atribuídas ao supervisor.
=======
     * Áreas cujos chamados o supervisor pode acompanhar e interagir.
>>>>>>> 615a019 (Melhorias)
     */
    public function areasSupervisionadas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_user')->withTimestamps();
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
     * Indica se o usuário possui o perfil de supervisor.
     */
    public function isSupervisor(): bool
    {
        return $this->hasRole('supervisor');
    }

    /**
<<<<<<< HEAD
=======
     * IDs das áreas que o supervisor pode acompanhar.
     *
     * @return array<int, int>
     */
    public function areasSupervisionadasIds(): array
    {
        return $this->areasSupervisionadas()
            ->pluck('areas.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Indica se o supervisor é responsável pela área informada.
     */
    public function supervisionaArea(int|string|null $areaId): bool
    {
        if ($areaId === null) {
            return false;
        }

        return in_array((int) $areaId, $this->areasSupervisionadasIds(), true);
    }

    /**
>>>>>>> 615a019 (Melhorias)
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
     * Indica se a visualização de chamados está limitada às áreas supervisionadas.
     */
    public function temVisaoSupervisionadaDeChamados(): bool
    {
        return $this->isSupervisor()
            && ! $this->hasAnyRole(['super_admin', 'admin', 'panel_user', 'tecnico']);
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
<<<<<<< HEAD
     * Indica se a visualização de chamados está limitada às áreas atribuídas.
     */
    public function temVisaoRestritaPorAreas(): bool
    {
        return $this->isSupervisor();
    }

    /**
     * IDs das áreas cujos chamados o supervisor pode visualizar e interagir.
     *
     * @return array<int, int>
     */
    public function areasSupervisionadasIds(): array
    {
        return $this->areasSupervisionadas()
            ->pluck('areas.id')
            ->map(fn ($id) => (int) $id)
            ->all();
=======
     * @var array<string, array<string, mixed>>|null
     */
    private ?array $acessosPermitidosCache = null;

    private ?string $acessosPermitidosChave = null;

    /**
     * Indica se o usuário possui visão restrita (somente próprios registros ou
     * unidades marcadas). Vale para chamados e checklists.
     */
    public function temVisaoRestrita(): bool
    {
        return $this->temVisaoRestritaDeChamados();
    }

    /**
     * Indica se o usuário pode visualizar o checklist informado.
     */
    public function podeVisualizarChecklist(Checklist $checklist): bool
    {
        if (! $this->temVisaoRestrita()) {
            return true;
        }

        if ((int) $checklist->user_id === (int) $this->id) {
            return true;
        }

        return in_array((int) $checklist->unidade_id, $this->unidadesVisiveisIds(), true);
    }

    /**
     * Indica se o usuário pode gerenciar o checklist (editar, excluir, itens e anexos).
     */
    public function podeGerenciarChecklist(Checklist $checklist): bool
    {
        if (! $this->temVisaoRestrita()) {
            return true;
        }

        return (int) $checklist->user_id === (int) $this->id;
>>>>>>> 615a019 (Melhorias)
    }

    /**
     * Indica se o usuário pode visualizar o chamado informado.
     */
    public function podeVisualizarChamado(Chamado $chamado): bool
    {
<<<<<<< HEAD
        if ($this->temVisaoRestritaPorAreas()) {
            return in_array((int) $chamado->area_id, $this->areasSupervisionadasIds(), true);
        }

        if (! $this->temVisaoRestritaDeChamados()) {
            return true;
        }

=======
>>>>>>> 615a019 (Melhorias)
        if ((int) $chamado->user_id === (int) $this->id) {
            return true;
        }

        $visaoRestrita = $this->temVisaoRestritaDeChamados();
        $visaoSupervisionada = $this->temVisaoSupervisionadaDeChamados();

        if (! $visaoRestrita && ! $visaoSupervisionada) {
            return true;
        }

        if ($visaoRestrita && in_array((int) $chamado->unidade_id, $this->unidadesVisiveisIds(), true)) {
            return true;
        }

        if ($visaoSupervisionada && $this->supervisionaArea($chamado->area_id)) {
            return true;
        }

        return false;
    }

    /**
     * Indica se o usuário pode registrar interações no chamado informado.
     */
    public function podeInteragirNoChamado(Chamado $chamado): bool
    {
        if (! $this->podeAcessarItem('interacoes') && ! $this->podeAcessarItem('chamados')) {
            return false;
        }

        return $chamado->podeReceberInteracaoDe($this);
    }

    /**
     * Indica se o usuário pode colocar o chamado "em atendimento".
     */
    public function podeIniciarAtendimentoEm(Chamado $chamado): bool
    {
        if ($chamado->status !== 'aberto' || ! $this->podeVisualizarChamado($chamado)) {
            return false;
        }

        if ($this->isTecnico()) {
            return $this->area_id !== null
                && (int) $this->area_id === (int) $chamado->area_id
                && ($this->podeAcessarItem('chamados') || $this->podeAcessarItem('atendimentos'));
        }

        if ($this->hasAnyRole(['super_admin', 'admin', 'supervisor'])) {
            return $this->podeAcessarItem('chamados')
                || $this->podeAcessarItem('atendimentos')
                || $this->podeAcessarItem('supervisao');
        }

        return false;
    }

    /**
     * Indica se o usuário deve escolher o técnico ao colocar o chamado em atendimento.
     * O técnico assume o próprio chamado sem preencher formulário.
     */
    public function deveDesignarTecnicoAoIniciar(): bool
    {
        return ! $this->isTecnico() && $this->hasAnyRole(['super_admin', 'admin', 'supervisor']);
    }

    /**
     * Indica se o usuário pode registrar interações/históricos no chamado informado.
     */
    public function podeRegistrarHistoricoEm(Chamado $chamado): bool
    {
        if ($chamado->status !== 'em_andamento' || ! $this->podeVisualizarChamado($chamado)) {
            return false;
        }

        if ($this->isSupervisor()) {
            return $this->podeAcessarItem('supervisao');
        }

        if ($this->isTecnico()) {
            return $this->area_id !== null
                && (int) $this->area_id === (int) $chamado->area_id
                && ($this->podeAcessarItem('chamados') || $this->podeAcessarItem('atendimentos'));
        }

        return $this->hasAnyRole(['super_admin', 'admin'])
            && ($this->podeAcessarItem('chamados')
                || $this->podeAcessarItem('atendimentos')
                || $this->podeAcessarItem('supervisao'));
    }

    /**
     * Tipo do histórico gerado quando o usuário registra uma interação.
     */
    public function tipoHistoricoParaInteracao(): string
    {
        if ($this->isSupervisor()) {
            return 'supervisor';
        }

        if ($this->isTecnico()) {
            return 'tecnico';
        }

        return 'interacao';
    }

    /**
     * Itens de acesso permitidos ao usuário.
     *
     * Quando o campo "Acessos permitidos" está preenchido, ele prevalece sobre
     * os papéis. Sem acessos explícitos, vale o padrão de cada item por papel.
     * Usuários sem nenhum papel recebem todos os itens, preservando o
     * comportamento de instalações recém-criadas.
     *
     * @return array<string, array<string, mixed>>
     */
    public function acessosPermitidos(): array
    {
        $chave = (string) json_encode([
            $this->acessos,
            $this->getRoleNames()->sort()->values()->all(),
        ]);

        if ($this->acessosPermitidosCache !== null && $this->acessosPermitidosChave === $chave) {
            return $this->acessosPermitidosCache;
        }

        $itens = $this->catalogoDeAcessos();

        if (is_array($this->acessos)) {
            $acessos = array_intersect_key($itens, array_flip($this->acessos));
        } elseif ($this->getRoleNames()->isEmpty()) {
            $acessos = $itens;
        } else {
            $acessos = array_filter(
                $itens,
                fn (array $item): bool => $this->hasAnyRole($item['padrao'] ?? []),
            );
        }

        $this->acessosPermitidosChave = $chave;

        return $this->acessosPermitidosCache = $acessos;
    }

    /**
     * Indica se o usuário pode acessar o item informado.
     */
    public function podeAcessarItem(string $item): bool
    {
        return array_key_exists($item, $this->acessosPermitidos());
    }

    /**
     * Módulos que o usuário pode acessar.
     *
     * Um módulo fica disponível quando o usuário possui pelo menos um dos
     * itens de acesso ligados a ele.
     *
     * @return array<string, array<string, mixed>>
     */
    public function modulosPermitidos(): array
    {
        $acessos = $this->acessosPermitidos();

        return array_filter(
            config('modules', []),
            fn (array $modulo, string $chave): bool => array_intersect_key(
                config("acessos.{$chave}.itens", []),
                $acessos,
            ) !== [],
            ARRAY_FILTER_USE_BOTH,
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
     * Primeira rota acessível do módulo informado.
     *
     * Usada no login e na troca de módulo para abrir uma tela que o usuário
     * realmente pode acessar, mesmo quando não possui o item "principal".
     */
    public function rotaInicialModulo(string $modulo): ?string
    {
        $acessos = $this->acessosPermitidos();

        foreach (config("acessos.{$modulo}.itens", []) as $chave => $item) {
            if (array_key_exists($chave, $acessos)) {
                return $item['rota'] ?? null;
            }
        }

        return null;
    }

    /**
     * Itens de acesso de todos os grupos do catálogo.
     *
     * @return array<string, array<string, mixed>>
     */
    private function catalogoDeAcessos(): array
    {
        $itens = [];

        foreach (config('acessos', []) as $grupo) {
            foreach ($grupo['itens'] ?? [] as $chave => $item) {
                $itens[$chave] = $item;
            }
        }

        return $itens;
    }

    /**
     * Define quais usuários podem acessar o painel administrativo.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'panel_user']);
    }
}
