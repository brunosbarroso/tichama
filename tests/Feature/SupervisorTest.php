<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupervisorTest extends TestCase
{
    use RefreshDatabase;

    protected Area $areaTi;

    protected Area $areaAr;

    protected Area $areaManutencao;

    protected Unidade $unidade;

    protected Setor $setor;

    protected User $solicitante;

    protected function setUp(): void
    {
        parent::setUp();

        $this->areaTi = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->areaAr = Area::create(['nome' => 'Ar Condicionado', 'slug' => 'ar-condicionado']);
        $this->areaManutencao = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pediatria']);
        $this->solicitante = User::factory()->create();
    }

    public function test_supervisor_role_defaults_to_supervisao_item_only(): void
    {
        $supervisor = $this->criarSupervisor([$this->areaTi->id, $this->areaAr->id]);

        $this->assertTrue($supervisor->isSupervisor());
        $this->assertTrue($supervisor->podeAcessarItem('supervisao'));
        $this->assertFalse($supervisor->podeAcessarItem('chamados'));
        $this->assertFalse($supervisor->podeAcessarItem('atendimentos'));
        $this->assertFalse($supervisor->podeAcessarItem('checklists'));
        $this->assertSame(['chamados'], array_keys($supervisor->modulosPermitidos()));

        $this->post(route('login'), [
            'username' => $supervisor->username,
            'password' => 'password',
        ])->assertRedirect(route('chamados.index'));

        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', ['supervisao'])
                ->where('auth.user.areas_supervisionadas', fn ($areas) => count($areas) === 2
                    && collect($areas)->pluck('nome')->sort()->values()->all() === ['Ar Condicionado', 'TI'])
            );
    }

    public function test_supervisor_sees_only_chamados_from_assigned_areas(): void
    {
        $chamadoTi = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $chamadoAr = $this->criarChamado($this->areaAr, 'Chamado de Ar Condicionado');
        $chamadoManutencao = $this->criarChamado($this->areaManutencao, 'Chamado de Manutenção');

        $supervisor = $this->criarSupervisor([$this->areaTi->id, $this->areaAr->id]);
        $this->colocarEmAtendimento($chamadoTi);
        $this->colocarEmAtendimento($chamadoAr);

        $this->actingAs($supervisor)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->has('painel.recentes', 2)->where('painel.totais.em_andamento', 2));
        $this->assertStringNotContainsString('Aberto;', $this->get('/chamados/relatorio')->streamedContent());
        $this->get('/chamados?busca=%23'.$chamadoManutencao->id)
            ->assertInertia(fn (Assert $page) => $page->where('chamados.total', 0));

        $this->actingAs($supervisor)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 2)
                ->where('chamados.data', fn ($chamados) => collect($chamados)
                    ->pluck('titulo')
                    ->sort()
                    ->values()
                    ->all() === ['Chamado de Ar Condicionado', 'Chamado de TI'])
            );

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamadoTi))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('chamado.titulo', 'Chamado de TI')
                ->where('podeInteragir', true)
            );

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamadoAr))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('podeInteragir', true)
            );

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamadoManutencao))
            ->assertForbidden();
    }

    public function test_supervisor_without_assigned_areas_sees_no_chamados(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $supervisor = $this->criarSupervisor([]);

        $this->actingAs($supervisor)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 0)
            );

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamado))
            ->assertForbidden();
    }

    public function test_supervisor_can_register_interacao_on_chamado_of_assigned_area(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $this->colocarEmAtendimento($chamado);
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamado), [
                'descricao' => 'Solicitante orientado a reiniciar o equipamento.',
            ])
            ->assertRedirect(route('chamados.show', $chamado))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $supervisor->id,
            'tipo' => 'supervisor',
            'descricao' => 'Solicitante orientado a reiniciar o equipamento.',
        ]);

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('chamado.historicos.1.tipo', 'supervisor')
                ->where('chamado.historicos.1.descricao', 'Solicitante orientado a reiniciar o equipamento.')
            );
    }

    public function test_supervisor_cannot_register_interacao_on_chamado_of_unassigned_area(): void
    {
        $chamado = $this->criarChamado($this->areaManutencao, 'Chamado de Manutenção');
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamado), [
                'descricao' => 'Interação indevida.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'descricao' => 'Interação indevida.',
        ]);
    }

    public function test_interacao_requires_descricao_within_column_limit(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $this->colocarEmAtendimento($chamado);
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->from(route('chamados.show', $chamado))
            ->post(route('chamados.historicos.store', $chamado), [])
            ->assertRedirect(route('chamados.show', $chamado))
            ->assertSessionHasErrors('descricao');

        $this->actingAs($supervisor)
            ->from(route('chamados.show', $chamado))
            ->post(route('chamados.historicos.store', $chamado), [
                'descricao' => str_repeat('a', 256),
            ])
            ->assertRedirect(route('chamados.show', $chamado))
            ->assertSessionHasErrors('descricao');

        $this->assertDatabaseCount('chamado_historicos', 1);
    }

    public function test_interacao_is_allowed_only_while_chamado_is_em_andamento(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamado), ['descricao' => 'Antes do atendimento.'])
            ->assertForbidden();

        $this->colocarEmAtendimento($chamado);

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamado), ['descricao' => 'Durante o atendimento.'])
            ->assertRedirect(route('chamados.show', $chamado));

        $chamado->update(['status' => 'concluido']);

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamado), ['descricao' => 'Depois da conclusão.'])
            ->assertForbidden();

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'descricao' => 'Durante o atendimento.',
        ]);
        $this->assertDatabaseMissing('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'descricao' => 'Antes do atendimento.',
        ]);
        $this->assertDatabaseMissing('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'descricao' => 'Depois da conclusão.',
        ]);
    }

    public function test_technician_admin_and_super_admin_can_interact_while_em_atendimento(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $this->colocarEmAtendimento($chamado);

        $tecnico = $this->criarUsuarioComPapel('tecnico', ['area_id' => $this->areaTi->id]);
        $admin = $this->criarUsuarioComPapel('admin');
        $superAdmin = $this->criarUsuarioComPapel('super_admin');

        $participantes = [
            [$tecnico, 'tecnico'],
            [$admin, 'interacao'],
            [$superAdmin, 'interacao'],
        ];

        foreach ($participantes as [$user, $tipo]) {
            $this->actingAs($user)
                ->post(route('chamados.historicos.store', $chamado), [
                    'descricao' => 'Interação de '.$user->name.'.',
                ])
                ->assertRedirect(route('chamados.show', $chamado));

            $this->assertDatabaseHas('chamado_historicos', [
                'chamado_id' => $chamado->id,
                'user_id' => $user->id,
                'tipo' => $tipo,
                'descricao' => 'Interação de '.$user->name.'.',
            ]);
        }
    }

    public function test_usuario_and_technician_from_another_area_cannot_interact(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $this->colocarEmAtendimento($chamado);

        $usuarios = [
            $this->criarUsuarioComPapel('usuario'),
            $this->criarUsuarioComPapel('tecnico', ['area_id' => $this->areaManutencao->id]),
            $this->criarSupervisor([$this->areaManutencao->id]),
        ];

        foreach ($usuarios as $user) {
            $this->actingAs($user)
                ->post(route('chamados.historicos.store', $chamado), [
                    'descricao' => 'Interação indevida.',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'descricao' => 'Interação indevida.',
        ]);
    }

    public function test_supervisor_can_put_chamado_em_atendimento_designating_a_tecnico_of_assigned_area(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $tecnicoTi = $this->criarUsuarioComPapel('tecnico', ['area_id' => $this->areaTi->id]);
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->post(route('chamados.atendimento.iniciar', $chamado), [
                'tecnico_id' => $tecnicoTi->id,
            ])
            ->assertRedirect(route('chamados.show', $chamado))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('chamados', [
            'id' => $chamado->id,
            'status' => 'em_andamento',
            'tecnico_id' => $tecnicoTi->id,
        ]);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $supervisor->id,
            'tipo' => 'inicio',
            'descricao' => 'Chamado colocado em atendimento. Técnico designado: '.$tecnicoTi->name.'.',
        ]);
    }

    public function test_supervisor_cannot_put_chamado_em_atendimento_outside_assigned_areas_or_with_foreign_tecnico(): void
    {
        $chamadoTi = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $chamadoManutencao = $this->criarChamado($this->areaManutencao, 'Chamado de Manutenção');
        $tecnicoManutencao = $this->criarUsuarioComPapel('tecnico', ['area_id' => $this->areaManutencao->id]);
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)
            ->post(route('chamados.atendimento.iniciar', $chamadoManutencao), [
                'tecnico_id' => $tecnicoManutencao->id,
            ])
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->from(route('chamados.show', $chamadoTi))
            ->post(route('chamados.atendimento.iniciar', $chamadoTi), [
                'tecnico_id' => $tecnicoManutencao->id,
            ])
            ->assertRedirect(route('chamados.show', $chamadoTi))
            ->assertSessionHasErrors('tecnico_id');

        $this->assertDatabaseHas('chamados', [
            'id' => $chamadoTi->id,
            'status' => 'aberto',
            'tecnico_id' => null,
        ]);
    }

    public function test_supervisor_cannot_open_chamados_or_register_atendimentos_by_default(): void
    {
        $chamado = $this->criarChamado($this->areaTi, 'Chamado de TI');
        $supervisor = $this->criarSupervisor([$this->areaTi->id]);

        $this->actingAs($supervisor)->get(route('chamados.create'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('atendimentos.create', $chamado))->assertForbidden();
    }

    public function test_supervisor_with_explicit_chamados_access_stays_limited_to_assigned_areas(): void
    {
        $chamadoManutencao = $this->criarChamado($this->areaManutencao, 'Chamado de Manutenção');
        $supervisor = $this->criarSupervisor([$this->areaTi->id], ['supervisao', 'chamados']);

        $this->actingAs($supervisor)
            ->get(route('chamados.show', $chamadoManutencao))
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->post(route('chamados.historicos.store', $chamadoManutencao), [
                'descricao' => 'Interação indevida.',
            ])
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->areaManutencao->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Área não atribuída',
                'descricao' => 'Não deveria ser aceito.',
                'prioridade' => 'media',
            ])
            ->assertRedirect(route('chamados.create'))
            ->assertSessionHasErrors('area_id');

        $this->assertDatabaseCount('chamados', 1);
    }

    public function test_admin_can_assign_and_update_supervised_areas_in_filament(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $papel = Role::findOrCreate('supervisor', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Supervisor Novo',
                'username' => 'supervisornovo',
                'email' => null,
                'password' => 'password',
                'roles' => [$papel->id],
                'areasSupervisionadas' => [$this->areaTi->id, $this->areaAr->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $supervisor = User::where('username', 'supervisornovo')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$this->areaTi->id, $this->areaAr->id],
            $supervisor->areasSupervisionadas()->pluck('areas.id')->all(),
        );

        Livewire::test(EditUser::class, ['record' => $supervisor->getRouteKey()])
            ->assertFormSet([
                'areasSupervisionadas' => [$this->areaTi->id, $this->areaAr->id],
            ])
            ->fillForm([
                'areasSupervisionadas' => [$this->areaManutencao->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            [$this->areaManutencao->id],
            $supervisor->fresh()->areasSupervisionadas()->pluck('areas.id')->all(),
        );
    }

    private function colocarEmAtendimento(Chamado $chamado): void
    {
        $chamado->update(['status' => 'em_andamento']);
    }

    private function criarChamado(Area $area, string $titulo): Chamado
    {
        $chamado = $this->solicitante->chamados()->create([
            'area_id' => $area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => $titulo,
            'descricao' => 'Descrição de '.$titulo.'.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        $chamado->historicos()->create([
            'user_id' => $this->solicitante->id,
            'tipo' => 'abertura',
            'descricao' => 'Chamado aberto por '.$this->solicitante->name.'.',
        ]);

        return $chamado;
    }

    /**
     * @param  array<int, int>  $areas
     * @param  array<int, string>|null  $acessos
     */
    private function criarSupervisor(array $areas, ?array $acessos = null): User
    {
        $user = $this->criarUsuarioComPapel('supervisor', $acessos === null ? [] : ['acessos' => $acessos]);
        $user->areasSupervisionadas()->sync($areas);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function criarUsuarioComPapel(string $papel, array $attributes = []): User
    {
        Role::findOrCreate($papel, 'web');

        $user = User::factory()->create($attributes);
        $user->assignRole($papel);

        return $user;
    }
}
