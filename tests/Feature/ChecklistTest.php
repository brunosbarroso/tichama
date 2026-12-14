<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected User $tecnico;

    protected Area $area;

    protected TipoChecklist $tipoChecklist;

    protected Unidade $unidade;

    protected Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->tipoChecklist = TipoChecklist::create(['nome' => 'Inspeção preventiva']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
        $this->tecnico = $this->criarUsuarioComPapel('tecnico');
    }

    public function test_guests_are_redirected_from_checklists(): void
    {
        $this->get(route('checklists.index'))->assertRedirect(route('login'));
        $this->get(route('checklists.create'))->assertRedirect(route('login'));
    }

    public function test_usuario_role_cannot_access_checklists(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('checklists.index'))
            ->assertForbidden();
    }

    public function test_tecnico_can_create_a_checklist_with_items(): void
    {
        $response = $this->actingAs($this->tecnico)->post(route('checklists.store'), [
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção preventiva do ar-condicionado',
            'descricao' => 'Verificar o equipamento do corredor.',
            'itens' => ['Conferir filtro', 'Medir temperatura'],
        ]);

        $checklist = Checklist::firstOrFail();

        $response->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('checklists', [
            'id' => $checklist->id,
            'user_id' => $this->tecnico->id,
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção preventiva do ar-condicionado',
            'status' => 'aberto',
        ]);

        $this->assertSame(
            ['Conferir filtro', 'Medir temperatura'],
            $checklist->itens()->pluck('descricao')->all(),
        );
    }

    public function test_checklist_requires_tipo_checklist(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('checklists.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Checklist sem tipo',
                'itens' => ['Item 1'],
            ])
            ->assertSessionHasErrors('tipo_checklist_id');

        $this->assertDatabaseCount('checklists', 0);
    }

    public function test_checklist_requires_at_least_one_item(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('checklists.store'), [
                'area_id' => $this->area->id,
                'tipo_checklist_id' => $this->tipoChecklist->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Checklist sem itens',
                'itens' => [],
            ])
            ->assertSessionHasErrors('itens');

        $this->assertDatabaseCount('checklists', 0);
    }

    public function test_tecnico_can_add_toggle_and_remove_items(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);

        $this->actingAs($this->tecnico)
            ->post(route('checklists.itens.store', $checklist), [
                'descricao' => 'Medir temperatura',
            ])
            ->assertRedirect();

        $item = $checklist->itens()->where('descricao', 'Medir temperatura')->firstOrFail();

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'concluido' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue($item->fresh()->concluido);
        $this->assertSame(50, $checklist->fresh()->progresso());

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.itens.destroy', [$checklist, $item]))
            ->assertRedirect();

        $this->assertDatabaseMissing('checklist_itens', ['id' => $item->id]);
    }

    public function test_tecnico_can_set_item_alerta_em_execucao_and_observacao(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'em_execucao',
                'observacao' => 'Aguardando chegada do filtro novo.',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('em_execucao', $item->status);
        $this->assertFalse($item->concluido);
        $this->assertSame('Aguardando chegada do filtro novo.', $item->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'alerta',
                'observacao' => 'Equipamento apresentando ruído forte.',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('alerta', $item->status);
        $this->assertFalse($item->concluido);
        $this->assertSame('Equipamento apresentando ruído forte.', $item->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'concluido',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('concluido', $item->status);
        $this->assertTrue($item->concluido);
        $this->assertSame(100, $checklist->fresh()->progresso());

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'observacao' => '   ',
            ])
            ->assertRedirect();

        $this->assertNull($item->fresh()->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'invalido',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_checklist_can_generate_a_chamado_and_keep_the_link(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro', 'Medir temperatura']);

        $response = $this->actingAs($this->tecnico)
            ->post(route('checklists.gerar-chamado', $checklist));

        $chamado = Chamado::firstOrFail();

        $response->assertRedirect(route('chamados.show', $chamado));

        $this->assertDatabaseHas('chamado_checklist', [
            'chamado_id' => $chamado->id,
            'checklist_id' => $checklist->id,
        ]);

        $this->assertStringContainsString('Conferir filtro', $chamado->descricao);
        $this->assertStringContainsString('Medir temperatura', $chamado->descricao);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $this->tecnico->id,
            'tipo' => 'abertura',
        ]);
    }

    public function test_chamado_can_generate_a_checklist_and_keep_the_link(): void
    {
        $chamado = $this->criarChamado();

        $response = $this->actingAs($this->tecnico)
            ->post(route('checklists.de-chamado', $chamado));

        $checklist = Checklist::firstOrFail();

        $response->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('chamado_checklist', [
            'chamado_id' => $chamado->id,
            'checklist_id' => $checklist->id,
        ]);

        $this->assertSame($chamado->unidade_id, $checklist->unidade_id);
        $this->assertSame($chamado->setor_id, $checklist->setor_id);
        $this->assertDatabaseHas('checklist_itens', ['checklist_id' => $checklist->id]);
    }

    public function test_usuario_role_cannot_generate_checklist_from_chamado(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');
        $chamado = $this->criarChamado();

        $this->actingAs($usuario)
            ->post(route('checklists.de-chamado', $chamado))
            ->assertForbidden();
    }

    public function test_checklist_can_be_updated_and_removed(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $outroTipo = TipoChecklist::create(['nome' => 'Rotina diária']);

        $this->actingAs($this->tecnico)
            ->put(route('checklists.update', $checklist), [
                'area_id' => $this->area->id,
                'tipo_checklist_id' => $outroTipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Inspeção concluída',
                'descricao' => 'Checklist finalizado.',
                'status' => 'concluido',
            ])
            ->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('checklists', [
            'id' => $checklist->id,
            'tipo_checklist_id' => $outroTipo->id,
            'titulo' => 'Inspeção concluída',
            'status' => 'concluido',
        ]);

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.destroy', $checklist))
            ->assertRedirect(route('checklists.index'));

        $this->assertDatabaseMissing('checklists', ['id' => $checklist->id]);
        $this->assertDatabaseMissing('checklist_itens', ['checklist_id' => $checklist->id]);
    }

    public function test_checklist_pages_render(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $chamado = $this->criarChamado();
        $checklist->chamados()->attach($chamado);

        $this->actingAs($this->tecnico)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Index')
                ->where('checklists.data.0.titulo', 'Inspeção de rotina')
                ->where('checklists.data.0.tipo_checklist.nome', 'Inspeção preventiva')
                ->has('unidades', 1)
                ->has('tipos', 1)
                ->where('filtros.q', '')
                ->where('filtros.unidade', null)
                ->where('filtros.tipo', null)
                ->where('filtros.status', '')
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Create')
                ->has('areas', 1)
                ->has('tipos', 1)
                ->has('unidades', 1)
                ->has('setores', 0)
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.show', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Show')
                ->where('checklist.id', $checklist->id)
                ->where('checklist.tipo_checklist.nome', 'Inspeção preventiva')
                ->where('checklist.itens.0.descricao', 'Conferir filtro')
                ->where('checklist.chamados.0.titulo', 'Ar-condicionado com falha')
                ->has('chamadosDisponiveis', 0)
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.edit', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Edit')
                ->where('checklist.id', $checklist->id)
                ->where('checklist.tipo_checklist_id', $this->tipoChecklist->id)
                ->has('areas', 1)
                ->has('tipos', 1)
                ->has('unidades', 1)
                ->has('setores', 1)
            );

        $this->actingAs($this->tecnico)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('chamado.checklists.0.titulo', 'Inspeção de rotina')
            );

        $this->actingAs($this->tecnico)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', fn ($acessos) => collect($acessos)->contains('checklists'))
            );
    }

    private function criarChecklist(array $itens = ['Conferir filtro']): Checklist
    {
        $checklist = $this->tecnico->checklists()->create([
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção de rotina',
            'descricao' => 'Checklist de teste.',
            'status' => 'aberto',
        ]);

        foreach (array_values($itens) as $indice => $descricao) {
            $checklist->itens()->create([
                'descricao' => $descricao,
                'ordem' => $indice + 1,
            ]);
        }

        return $checklist;
    }

    private function criarChamado(): Chamado
    {
        return Chamado::create([
            'user_id' => $this->tecnico->id,
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Ar-condicionado com falha',
            'descricao' => 'O equipamento não está gelando.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);
    }

    private function criarUsuarioComPapel(string $papel): User
    {
        Role::findOrCreate($papel, 'web');

        $user = User::factory()->create([
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
        ]);

        $user->assignRole($papel);

        return $user;
    }
}
