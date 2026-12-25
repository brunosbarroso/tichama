<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChamadoTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Area $area;

    protected Unidade $unidade;

    protected Setor $setor;

    protected DefinicaoProblema $definicao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
        $this->definicao = DefinicaoProblema::create([
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);
    }

    public function test_guests_are_redirected_from_chamados(): void
    {
        $this->get(route('chamados.index'))->assertRedirect(route('login'));
        $this->get(route('chamados.create'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_a_chamado(): void
    {
        $response = $this->actingAs($this->user)->post(route('chamados.store'), [
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'definicao_problema_id' => $this->definicao->id,
            'titulo' => 'Ar-condicionado sem funcionar',
            'descricao' => 'O aparelho do corredor não está gelando.',
            'prioridade' => 'alta',
        ]);

        $chamado = Chamado::firstOrFail();

        $response->assertRedirect(route('chamados.show', $chamado));

        $this->assertDatabaseHas('chamados', [
            'id' => $chamado->id,
            'user_id' => $this->user->id,
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'definicao_problema_id' => $this->definicao->id,
            'titulo' => 'Ar-condicionado sem funcionar',
            'prioridade' => 'alta',
            'status' => 'aberto',
        ]);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $this->user->id,
            'tipo' => 'abertura',
            'descricao' => 'Chamado aberto por '.$this->user->name.'.',
        ]);
    }

    public function test_definicao_must_belong_to_the_selected_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $definicaoOutraArea = DefinicaoProblema::create([
            'area_id' => $outraArea->id,
            'nome' => 'Infiltração',
        ]);

        $response = $this->actingAs($this->user)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'definicao_problema_id' => $definicaoOutraArea->id,
                'titulo' => 'Tipo de outra área',
                'descricao' => 'Não deveria ser aceito.',
                'prioridade' => 'media',
            ]);

        $response->assertRedirect(route('chamados.create'));
        $response->assertSessionHasErrors('definicao_problema_id');

        $this->assertDatabaseCount('chamados', 0);
        $this->assertDatabaseCount('chamado_historicos', 0);
    }

    public function test_setor_must_belong_to_the_selected_unidade(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Outra unidade']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $response = $this->actingAs($this->user)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $outroSetor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Teste inválido',
                'descricao' => 'Setor de outra unidade.',
                'prioridade' => 'baixa',
            ]);

        $response->assertRedirect(route('chamados.create'));
        $response->assertSessionHasErrors('setor_id');

        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_chamado_fields_are_required(): void
    {
        $response = $this->actingAs($this->user)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), []);

        $response->assertRedirect(route('chamados.create'));
        $response->assertSessionHasErrors([
            'area_id',
            'unidade_id',
            'setor_id',
            'definicao_problema_id',
            'titulo',
            'descricao',
            'prioridade',
        ]);

        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_prioridade_must_be_valid(): void
    {
        $response = $this->actingAs($this->user)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Teste',
                'descricao' => 'Teste',
                'prioridade' => 'urgentissima',
            ]);

        $response->assertSessionHasErrors('prioridade');
        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_index_and_show_pages_display_chamados(): void
    {
        $chamado = $this->user->chamados()->create([
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'definicao_problema_id' => $this->definicao->id,
            'titulo' => 'Chamado visível',
            'descricao' => 'Descrição visível.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        $chamado->historicos()->create([
            'user_id' => $this->user->id,
            'tipo' => 'abertura',
            'descricao' => 'Chamado aberto por '.$this->user->name.'.',
        ]);

        $this->actingAs($this->user)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.titulo', 'Chamado visível')
            );

        $this->actingAs($this->user)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('chamado.titulo', 'Chamado visível')
                ->where('chamado.setor.nome', 'Pronto Socorro')
                ->where('chamado.definicao_problema.nome', 'Falha de hardware')
                ->where('chamado.historicos.0.descricao', 'Chamado aberto por '.$this->user->name.'.')
            );
    }

    public function test_usuario_role_can_open_chamado_for_own_unidade_and_setor(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Chamado do meu setor',
                'descricao' => 'Abrindo chamado para a minha unidade.',
                'prioridade' => 'media',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('chamados', [
            'user_id' => $usuario->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
        ]);
    }

    public function test_usuario_role_cannot_open_chamado_for_another_unidade(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $usuario = $this->criarUsuarioComPapel('usuario');

        $response = $this->actingAs($usuario)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $outraUnidade->id,
                'setor_id' => $outroSetor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Unidade indevida',
                'descricao' => 'Não deveria ser aceito.',
                'prioridade' => 'media',
            ]);

        $response->assertRedirect(route('chamados.create'));
        $response->assertSessionHasErrors('unidade_id');

        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_usuario_role_cannot_open_chamado_for_another_setor_of_the_same_unidade(): void
    {
        $outroSetor = $this->unidade->setores()->create(['nome' => 'UTI']);

        $usuario = $this->criarUsuarioComPapel('usuario');

        $response = $this->actingAs($usuario)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $outroSetor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Setor indevido',
                'descricao' => 'Não deveria ser aceito.',
                'prioridade' => 'media',
            ]);

        $response->assertRedirect(route('chamados.create'));
        $response->assertSessionHasErrors('setor_id');

        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_tecnico_can_open_chamado_for_any_unidade_and_setor(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $tecnico = $this->criarUsuarioComPapel('tecnico');

        $this->actingAs($tecnico)
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $outraUnidade->id,
                'setor_id' => $outroSetor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Chamado em outra unidade',
                'descricao' => 'Técnico pode abrir para qualquer unidade.',
                'prioridade' => 'media',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('chamados', [
            'user_id' => $tecnico->id,
            'unidade_id' => $outraUnidade->id,
            'setor_id' => $outroSetor->id,
        ]);
    }

    public function test_admin_can_open_chamado_for_any_unidade_and_setor(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $admin = $this->criarUsuarioComPapel('admin');

        $this->actingAs($admin)
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $outraUnidade->id,
                'setor_id' => $outroSetor->id,
                'definicao_problema_id' => $this->definicao->id,
                'titulo' => 'Chamado administrativo',
                'descricao' => 'Admin pode abrir para qualquer unidade.',
                'prioridade' => 'media',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('chamados', [
            'user_id' => $admin->id,
            'unidade_id' => $outraUnidade->id,
            'setor_id' => $outroSetor->id,
        ]);
    }

    public function test_create_page_prefills_and_limits_unidade_and_setor_for_usuario_role(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('chamados.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Create')
                ->where('ehUsuarioRestrito', true)
                ->where('unidadeSelecionada', $this->unidade->id)
                ->where('setorSelecionado', $this->setor->id)
                ->has('unidades', 1)
                ->where('unidades.0.nome', 'HFM')
            );
    }

    public function test_create_page_prefills_own_local_but_lists_all_unidades_for_tecnico(): void
    {
        Unidade::create(['nome' => 'Filial']);

        $tecnico = $this->criarUsuarioComPapel('tecnico');

        $this->actingAs($tecnico)
            ->get(route('chamados.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Create')
                ->where('ehUsuarioRestrito', false)
                ->where('unidadeSelecionada', $this->unidade->id)
                ->where('setorSelecionado', $this->setor->id)
                ->has('unidades', 2)
                ->where('unidades.0.nome', 'Filial')
            );
    }

    public function test_usuario_role_sees_only_chamados_from_marked_unidades(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);
        $outroUsuario = User::factory()->create();

        $chamadoVisivel = $this->criarChamado($outroUsuario, $outraUnidade, $outroSetor, 'Chamado da filial');
        $chamadoOculto = $this->criarChamado($this->user, $this->unidade, $this->setor, 'Chamado do HFM');

        $usuario = $this->criarUsuarioComPapel('usuario');
        $usuario->unidadesVisualizaveis()->sync([$outraUnidade->id]);

        $this->actingAs($usuario)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.titulo', 'Chamado da filial')
            );

        $this->actingAs($usuario)
            ->get(route('chamados.show', $chamadoVisivel))
            ->assertOk();

        $this->actingAs($usuario)
            ->get(route('chamados.show', $chamadoOculto))
            ->assertForbidden();
    }

    public function test_usuario_role_without_marked_unidades_sees_only_own_unidade(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);
        $outroUsuario = User::factory()->create();

        $chamadoProprio = $this->criarChamado($this->user, $this->unidade, $this->setor, 'Chamado do HFM');
        $chamadoOutraUnidade = $this->criarChamado($outroUsuario, $outraUnidade, $outroSetor, 'Chamado da filial');

        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.titulo', 'Chamado do HFM')
            );

        $this->actingAs($usuario)
            ->get(route('chamados.show', $chamadoProprio))
            ->assertOk();

        $this->actingAs($usuario)
            ->get(route('chamados.show', $chamadoOutraUnidade))
            ->assertForbidden();
    }

    public function test_usuario_role_always_sees_own_chamado(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);

        $usuario = $this->criarUsuarioComPapel('usuario');
        $usuario->unidadesVisualizaveis()->sync([$outraUnidade->id]);

        $chamado = $this->criarChamado($usuario, $this->unidade, $this->setor, 'Chamado próprio');

        $this->actingAs($usuario)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.titulo', 'Chamado próprio')
            );

        $this->actingAs($usuario)
            ->get(route('chamados.show', $chamado))
            ->assertOk();
    }

    public function test_tecnico_sees_chamados_from_all_unidades(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);
        $outroUsuario = User::factory()->create();

        $chamado = $this->criarChamado($outroUsuario, $outraUnidade, $outroSetor, 'Chamado da filial');

        $tecnico = $this->criarUsuarioComPapel('tecnico');

        $this->actingAs($tecnico)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.titulo', 'Chamado da filial')
            );

        $this->actingAs($tecnico)
            ->get(route('chamados.show', $chamado))
            ->assertOk();
    }

    public function test_index_filters_chamados_por_busca_status_prioridade_area_e_unidade(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);
        $outroUsuario = User::factory()->create();

        $chamadoAlvo = Chamado::create([
            'user_id' => $this->user->id,
            'area_id' => $outraArea->id,
            'unidade_id' => $outraUnidade->id,
            'setor_id' => $outroSetor->id,
            'definicao_problema_id' => $this->definicao->id,
            'titulo' => 'Ar-condicionado central',
            'descricao' => 'Equipamento com vazamento.',
            'prioridade' => 'alta',
            'status' => 'em_andamento',
        ]);

        $this->criarChamado($outroUsuario, $this->unidade, $this->setor, 'Computador lento');
        $this->criarChamado($outroUsuario, $this->unidade, $this->setor, 'Impressora sem papel');

        $this->actingAs($this->user)
            ->get(route('chamados.index', [
                'q' => 'Ar-condicionado',
                'status' => 'em_andamento',
                'prioridade' => 'alta',
                'area' => $outraArea->id,
                'unidade' => $outraUnidade->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Index')
                ->has('chamados.data', 1)
                ->where('chamados.data.0.id', $chamadoAlvo->id)
                ->where('filtros.q', 'Ar-condicionado')
                ->where('filtros.status', 'em_andamento')
                ->where('filtros.prioridade', 'alta')
                ->where('filtros.area', $outraArea->id)
                ->where('filtros.unidade', $outraUnidade->id)
            );

        $this->actingAs($this->user)
            ->get(route('chamados.index', ['status' => 'cancelado']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('chamados.data', 0));
    }

    public function test_solicitante_pode_iniciar_e_cancelar_o_proprio_chamado_com_historico(): void
    {
        $chamado = $this->criarChamado($this->user, $this->unidade, $this->setor, 'Chamado com fluxo');

        $this->actingAs($this->user)
            ->patch(route('chamados.iniciar', $chamado))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('em_andamento', $chamado->fresh()->status);
        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $this->user->id,
            'tipo' => 'status',
            'descricao' => 'Chamado colocado em andamento por '.$this->user->name.'.',
        ]);

        $this->actingAs($this->user)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('podeGerenciar', true)
                ->where('chamado.status', 'em_andamento')
                ->where('chamado.historicos.0.tipo', 'status')
            );

        $this->actingAs($this->user)
            ->patch(route('chamados.cancelar', $chamado))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('cancelado', $chamado->fresh()->status);
        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $this->user->id,
            'tipo' => 'status',
            'descricao' => 'Chamado cancelado por '.$this->user->name.'.',
        ]);

        $this->actingAs($this->user)
            ->patch(route('chamados.iniciar', $chamado))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('cancelado', $chamado->fresh()->status);
    }

    public function test_usuario_sem_permissao_nao_altera_status_do_chamado(): void
    {
        $chamado = $this->criarChamado($this->user, $this->unidade, $this->setor, 'Chamado protegido');
        $outroUsuario = User::factory()->create();

        $this->actingAs($outroUsuario)
            ->patch(route('chamados.iniciar', $chamado))
            ->assertForbidden();

        $this->actingAs($outroUsuario)
            ->patch(route('chamados.cancelar', $chamado))
            ->assertForbidden();

        $this->assertSame('aberto', $chamado->fresh()->status);
        $this->assertDatabaseMissing('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'tipo' => 'status',
        ]);
    }

    public function test_chamado_concluido_nao_pode_ser_cancelado(): void
    {
        $chamado = $this->criarChamado($this->user, $this->unidade, $this->setor, 'Chamado concluído');
        $chamado->update(['status' => 'concluido']);

        $this->actingAs($this->user)
            ->patch(route('chamados.cancelar', $chamado))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('concluido', $chamado->fresh()->status);
    }

    private function criarChamado(User $solicitante, Unidade $unidade, Setor $setor, string $titulo): Chamado
    {
        return $solicitante->chamados()->create([
            'area_id' => $this->area->id,
            'unidade_id' => $unidade->id,
            'setor_id' => $setor->id,
            'definicao_problema_id' => $this->definicao->id,
            'titulo' => $titulo,
            'descricao' => 'Descrição de '.$titulo.'.',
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
