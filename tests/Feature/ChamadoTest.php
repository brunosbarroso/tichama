<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Chamado;
use App\Models\DefinicaoProblema;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Chamado visível');

        $this->actingAs($this->user)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertSee('Chamado visível')
            ->assertSee('Pronto Socorro')
            ->assertSee('Falha de hardware')
            ->assertSee('Histórico do chamado')
            ->assertSee('Chamado aberto por '.$this->user->name.'.');
    }
}
