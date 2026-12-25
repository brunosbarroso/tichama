<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\DefinicaoProblema;
use App\Modules\Chamados\Models\Material;
use App\Modules\Chamados\Models\TipoAtivo;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CadastrosTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Area $area;

    protected Unidade $unidade;

    protected Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
    }

    public function test_guests_cannot_manage_cadastros(): void
    {
        $this->get(route('ativos.index'))->assertRedirect(route('login'));
        $this->get(route('tipos-ativos.index'))->assertRedirect(route('login'));
        $this->get(route('materiais.index'))->assertRedirect(route('login'));
        $this->get(route('definicoes.index'))->assertRedirect(route('login'));
    }

    public function test_tipo_ativo_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->user)
            ->post(route('tipos-ativos.store'), [
                'area_id' => $this->area->id,
                'nome' => 'Computador',
            ])
            ->assertRedirect(route('tipos-ativos.index'));

        $tipo = TipoAtivo::firstOrFail();

        $this->assertDatabaseHas('tipos_ativos', [
            'id' => $tipo->id,
            'area_id' => $this->area->id,
            'nome' => 'Computador',
        ]);

        $this->actingAs($this->user)
            ->put(route('tipos-ativos.update', $tipo), [
                'area_id' => $this->area->id,
                'nome' => 'Notebook',
            ])
            ->assertRedirect(route('tipos-ativos.index'));

        $this->assertDatabaseHas('tipos_ativos', ['id' => $tipo->id, 'nome' => 'Notebook']);

        $this->actingAs($this->user)
            ->delete(route('tipos-ativos.destroy', $tipo))
            ->assertRedirect(route('tipos-ativos.index'));

        $this->assertDatabaseCount('tipos_ativos', 0);
    }

    public function test_tipo_ativo_nome_must_be_unique_within_the_area(): void
    {
        $this->criarTipo(['nome' => 'Computador']);
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);

        $this->actingAs($this->user)
            ->from(route('tipos-ativos.create'))
            ->post(route('tipos-ativos.store'), [
                'area_id' => $this->area->id,
                'nome' => 'Computador',
            ])
            ->assertRedirect(route('tipos-ativos.create'))
            ->assertSessionHasErrors('nome');

        $this->actingAs($this->user)->post(route('tipos-ativos.store'), [
            'area_id' => $outraArea->id,
            'nome' => 'Computador',
        ])->assertRedirect(route('tipos-ativos.index'));

        $this->assertDatabaseCount('tipos_ativos', 2);
    }

    public function test_tipo_ativo_with_ativos_cannot_be_deleted(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);
        $this->criarAtivo($tipo);

        $this->actingAs($this->user)
            ->delete(route('tipos-ativos.destroy', $tipo))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tipos_ativos', ['id' => $tipo->id]);
    }

    public function test_ativo_can_be_created_updated_and_deleted(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);

        $this->actingAs($this->user)->post(route('ativos.store'), [
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Computador da recepção',
            'propriedade' => 'proprio',
            'data_garantia' => '2027-01-31',
        ])->assertRedirect(route('ativos.index'));

        $ativo = Ativo::firstOrFail();

        $this->assertDatabaseHas('ativos', [
            'id' => $ativo->id,
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Computador da recepção',
            'propriedade' => 'proprio',
            'data_garantia' => '2027-01-31 00:00:00',
        ]);

        $this->actingAs($this->user)->put(route('ativos.update', $ativo), [
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Computador da portaria',
            'propriedade' => 'alugado',
            'data_garantia' => '2026-06-30',
        ])->assertRedirect(route('ativos.index'));

        $this->assertDatabaseHas('ativos', [
            'id' => $ativo->id,
            'descricao' => 'Computador da portaria',
            'propriedade' => 'alugado',
            'data_garantia' => '2026-06-30 00:00:00',
        ]);

        $this->actingAs($this->user)
            ->delete(route('ativos.destroy', $ativo))
            ->assertRedirect(route('ativos.index'));

        $this->assertDatabaseCount('ativos', 0);
    }

    public function test_ativo_setor_must_belong_to_the_selected_unidade(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);
        $outraUnidade = Unidade::create(['nome' => 'Outra unidade']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $this->actingAs($this->user)
            ->from(route('ativos.create'))
            ->post(route('ativos.store'), [
                'area_id' => $this->area->id,
                'tipo_ativo_id' => $tipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $outroSetor->id,
                'descricao' => 'Ativo inválido',
                'propriedade' => 'proprio',
            ])
            ->assertRedirect(route('ativos.create'))
            ->assertSessionHasErrors('setor_id');

        $this->assertDatabaseCount('ativos', 0);
    }

    public function test_ativo_tipo_must_belong_to_the_selected_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $tipoOutraArea = $this->criarTipo([
            'area_id' => $outraArea->id,
            'nome' => 'Mobiliário',
        ]);

        $this->actingAs($this->user)
            ->from(route('ativos.create'))
            ->post(route('ativos.store'), [
                'area_id' => $this->area->id,
                'tipo_ativo_id' => $tipoOutraArea->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'descricao' => 'Ativo com tipo de outra área',
                'propriedade' => 'proprio',
            ])
            ->assertRedirect(route('ativos.create'))
            ->assertSessionHasErrors('tipo_ativo_id');

        $this->assertDatabaseCount('ativos', 0);
    }

    public function test_ativo_propriedade_is_required_and_must_be_valid(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);

        $this->actingAs($this->user)
            ->from(route('ativos.create'))
            ->post(route('ativos.store'), [
                'area_id' => $this->area->id,
                'tipo_ativo_id' => $tipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'descricao' => 'Ativo sem propriedade',
            ])
            ->assertRedirect(route('ativos.create'))
            ->assertSessionHasErrors('propriedade');

        $this->actingAs($this->user)
            ->from(route('ativos.create'))
            ->post(route('ativos.store'), [
                'area_id' => $this->area->id,
                'tipo_ativo_id' => $tipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'descricao' => 'Ativo com propriedade inválida',
                'propriedade' => 'emprestado',
            ])
            ->assertRedirect(route('ativos.create'))
            ->assertSessionHasErrors('propriedade');

        $this->assertDatabaseCount('ativos', 0);
    }

    public function test_ativo_data_garantia_is_optional_but_must_be_a_valid_date(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);

        $this->actingAs($this->user)->post(route('ativos.store'), [
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Ativo sem garantia',
            'propriedade' => 'proprio',
        ])->assertRedirect(route('ativos.index'));

        $this->assertNull(Ativo::firstOrFail()->data_garantia);

        $this->actingAs($this->user)
            ->from(route('ativos.create'))
            ->post(route('ativos.store'), [
                'area_id' => $this->area->id,
                'tipo_ativo_id' => $tipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'descricao' => 'Ativo com garantia inválida',
                'propriedade' => 'proprio',
                'data_garantia' => 'data-invalida',
            ])
            ->assertRedirect(route('ativos.create'))
            ->assertSessionHasErrors('data_garantia');

        $this->assertDatabaseCount('ativos', 1);
    }

    public function test_setor_with_ativos_cannot_be_deleted(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);
        $this->criarAtivo($tipo);

        $this->actingAs($this->user)
            ->delete(route('setores.destroy', $this->setor))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('setores', ['id' => $this->setor->id]);
    }

    public function test_ativos_por_area_returns_only_assets_of_the_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $tipoTi = $this->criarTipo(['nome' => 'Computador']);
        $tipoManutencao = $this->criarTipo([
            'area_id' => $outraArea->id,
            'nome' => 'Mobiliário',
        ]);

        $ativoTi = $this->criarAtivo($tipoTi, ['descricao' => 'Computador da TI']);
        $this->criarAtivo($tipoManutencao, [
            'area_id' => $outraArea->id,
            'descricao' => 'Cadeira da manutenção',
        ]);

        $this->actingAs($this->user)
            ->getJson(route('areas.ativos', $this->area))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'id' => $ativoTi->id,
                'descricao' => 'Computador da TI',
                'tipo' => 'Computador',
                'unidade' => 'HFM',
                'setor' => 'Pronto Socorro',
            ]);
    }

    public function test_tipos_por_area_returns_only_types_of_the_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $tipoTi = $this->criarTipo(['nome' => 'Computador']);
        $this->criarTipo(['area_id' => $outraArea->id, 'nome' => 'Mobiliário']);

        $this->actingAs($this->user)
            ->getJson(route('areas.tipos-ativos', $this->area))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'id' => $tipoTi->id,
                'nome' => 'Computador',
            ]);
    }

    public function test_material_can_be_created_and_nome_must_be_unique(): void
    {
        $this->actingAs($this->user)->post(route('materiais.store'), [
            'nome' => 'Cabo de rede',
            'unidade_medida' => 'm',
            'descricao' => 'Cabo cat. 6',
        ])->assertRedirect(route('materiais.index'));

        $material = Material::firstOrFail();

        $this->assertDatabaseHas('materiais', [
            'id' => $material->id,
            'nome' => 'Cabo de rede',
            'unidade_medida' => 'm',
        ]);

        $this->actingAs($this->user)->put(route('materiais.update', $material), [
            'nome' => 'Cabo de rede cat. 6',
            'unidade_medida' => 'm',
            'descricao' => 'Cabo atualizado',
        ])->assertRedirect(route('materiais.index'));

        $this->assertDatabaseHas('materiais', [
            'id' => $material->id,
            'nome' => 'Cabo de rede cat. 6',
        ]);

        $this->actingAs($this->user)
            ->from(route('materiais.create'))
            ->post(route('materiais.store'), [
                'nome' => 'Cabo de rede cat. 6',
                'unidade_medida' => 'm',
            ])
            ->assertRedirect(route('materiais.create'))
            ->assertSessionHasErrors('nome');

        $this->assertDatabaseCount('materiais', 1);

        $this->actingAs($this->user)
            ->delete(route('materiais.destroy', $material))
            ->assertRedirect(route('materiais.index'));

        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_material_can_be_linked_to_asset_types(): void
    {
        $impressora = $this->criarTipo(['nome' => 'Impressora']);
        $computador = $this->criarTipo(['nome' => 'Computador']);

        $this->actingAs($this->user)->post(route('materiais.store'), [
            'nome' => 'Toner',
            'unidade_medida' => 'un',
            'descricao' => 'Toner para impressora.',
            'tipos_ativos' => [$impressora->id],
        ])->assertRedirect(route('materiais.index'));

        $material = Material::where('nome', 'Toner')->firstOrFail();

        $this->assertDatabaseHas('material_tipo_ativo', [
            'material_id' => $material->id,
            'tipo_ativo_id' => $impressora->id,
        ]);

        $this->actingAs($this->user)->put(route('materiais.update', $material), [
            'nome' => 'Toner',
            'unidade_medida' => 'un',
            'descricao' => 'Toner para impressora.',
            'tipos_ativos' => [$computador->id],
        ])->assertRedirect(route('materiais.index'));

        $this->assertDatabaseMissing('material_tipo_ativo', [
            'material_id' => $material->id,
            'tipo_ativo_id' => $impressora->id,
        ]);

        $this->assertDatabaseHas('material_tipo_ativo', [
            'material_id' => $material->id,
            'tipo_ativo_id' => $computador->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('materiais.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materiais/Index')
                ->where('materiais.data.0.nome', 'Toner')
                ->where('materiais.data.0.tipos_ativos.0.nome', 'Computador')
            );
    }

    public function test_material_rejects_an_unknown_asset_type(): void
    {
        $this->actingAs($this->user)
            ->from(route('materiais.create'))
            ->post(route('materiais.store'), [
                'nome' => 'Toner',
                'unidade_medida' => 'un',
                'tipos_ativos' => [99999],
            ])
            ->assertRedirect(route('materiais.create'))
            ->assertSessionHasErrors('tipos_ativos.0');

        $this->assertDatabaseCount('materiais', 0);
        $this->assertDatabaseCount('material_tipo_ativo', 0);
    }

    public function test_definicao_must_be_unique_within_the_area(): void
    {
        $this->actingAs($this->user)->post(route('definicoes.store'), [
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ])->assertRedirect(route('definicoes.index'));

        $this->assertDatabaseHas('definicoes_problemas', [
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);

        $this->actingAs($this->user)
            ->from(route('definicoes.create'))
            ->post(route('definicoes.store'), [
                'area_id' => $this->area->id,
                'nome' => 'Falha de hardware',
            ])
            ->assertRedirect(route('definicoes.create'))
            ->assertSessionHasErrors('nome');

        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);

        $this->actingAs($this->user)->post(route('definicoes.store'), [
            'area_id' => $outraArea->id,
            'nome' => 'Falha de hardware',
        ])->assertRedirect(route('definicoes.index'));

        $this->assertDatabaseCount('definicoes_problemas', 2);
    }

    public function test_chamado_can_reference_an_asset_from_the_selected_area(): void
    {
        $tipo = $this->criarTipo(['nome' => 'Computador']);
        $ativo = $this->criarAtivo($tipo);
        $definicao = DefinicaoProblema::create([
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);

        $this->actingAs($this->user)->post(route('chamados.store'), [
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'ativo_id' => $ativo->id,
            'definicao_problema_id' => $definicao->id,
            'titulo' => 'Computador não liga',
            'descricao' => 'O computador da recepção não liga.',
            'prioridade' => 'media',
        ])->assertRedirect();

        $this->assertDatabaseHas('chamados', [
            'area_id' => $this->area->id,
            'ativo_id' => $ativo->id,
            'definicao_problema_id' => $definicao->id,
        ]);
    }

    public function test_chamado_cannot_reference_an_asset_from_another_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $tipo = $this->criarTipo(['area_id' => $outraArea->id, 'nome' => 'Mobiliário']);
        $ativo = $this->criarAtivo($tipo, ['area_id' => $outraArea->id]);
        $definicao = DefinicaoProblema::create([
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);

        $this->actingAs($this->user)
            ->from(route('chamados.create'))
            ->post(route('chamados.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'ativo_id' => $ativo->id,
                'definicao_problema_id' => $definicao->id,
                'titulo' => 'Ativo de outra área',
                'descricao' => 'Não deveria ser aceito.',
                'prioridade' => 'baixa',
            ])
            ->assertRedirect(route('chamados.create'))
            ->assertSessionHasErrors('ativo_id');

        $this->assertDatabaseCount('chamados', 0);
    }

    public function test_definicoes_por_area_returns_only_definitions_of_the_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $definicaoTi = DefinicaoProblema::create([
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);
        DefinicaoProblema::create([
            'area_id' => $outraArea->id,
            'nome' => 'Infiltração',
        ]);

        $this->actingAs($this->user)
            ->getJson(route('areas.definicoes', $this->area))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'id' => $definicaoTi->id,
                'nome' => 'Falha de hardware',
            ]);
    }

    /**
     * Cria um tipo de ativo usando a área padrão do teste.
     *
     * @param  array<string, mixed>  $atributos
     */
    public function test_listagens_de_cadastros_filtram_por_busca_e_area(): void
    {
        $outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Oficina']);

        $tipoArea = $this->criarTipo(['nome' => 'Notebook']);
        $tipoFora = $this->criarTipo(['area_id' => $outraArea->id, 'nome' => 'Notebook Dell']);

        $ativoArea = $this->criarAtivo($tipoFora, [
            'area_id' => $outraArea->id,
            'descricao' => 'Notebook Dell 5420',
        ]);
        $this->criarAtivo($tipoArea, ['descricao' => 'Cadeira giratória']);

        $definicaoArea = DefinicaoProblema::create(['area_id' => $outraArea->id, 'nome' => 'Tela quebrada']);
        DefinicaoProblema::create(['area_id' => $this->area->id, 'nome' => 'Sem rede']);

        $material = Material::create(['nome' => 'Toner preto', 'unidade_medida' => 'un', 'descricao' => 'Cartucho']);
        Material::create(['nome' => 'Cabo HDMI', 'unidade_medida' => 'un', 'descricao' => 'Cabo 2m']);

        $this->actingAs($this->user)
            ->get(route('areas.index', ['q' => 'Manut']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('areas.data', 1)
                ->where('areas.data.0.id', $outraArea->id)
                ->where('filtros.q', 'Manut')
            );

        $this->actingAs($this->user)
            ->get(route('unidades.index', ['q' => 'Fili']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('unidades.data', 1)
                ->where('unidades.data.0.id', $outraUnidade->id)
                ->where('filtros.q', 'Fili')
            );

        $this->actingAs($this->user)
            ->get(route('tipos-ativos.index', ['q' => 'Dell', 'area' => $outraArea->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tipos.data', 1)
                ->where('tipos.data.0.id', $tipoFora->id)
                ->where('filtros.q', 'Dell')
                ->where('filtros.area', $outraArea->id)
            );

        $this->actingAs($this->user)
            ->get(route('ativos.index', ['q' => 'Dell', 'area' => $outraArea->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ativos.data', 1)
                ->where('ativos.data.0.id', $ativoArea->id)
                ->where('filtros.q', 'Dell')
                ->where('filtros.area', $outraArea->id)
            );

        $this->actingAs($this->user)
            ->get(route('definicoes.index', ['q' => 'Tela', 'area' => $outraArea->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('definicoes.data', 1)
                ->where('definicoes.data.0.id', $definicaoArea->id)
                ->where('filtros.q', 'Tela')
                ->where('filtros.area', $outraArea->id)
            );

        $this->actingAs($this->user)
            ->get(route('materiais.index', ['q' => 'Toner']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('materiais.data', 1)
                ->where('materiais.data.0.id', $material->id)
                ->where('filtros.q', 'Toner')
            );

        $this->actingAs($this->user)
            ->get(route('setores.index', ['q' => 'Ofic', 'unidade' => $outraUnidade->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('setores.data', 1)
                ->where('setores.data.0.id', $outroSetor->id)
                ->where('filtros.q', 'Ofic')
                ->where('filtros.unidade', $outraUnidade->id)
            );

        TipoChecklist::create(['nome' => 'Preventiva']);
        TipoChecklist::create(['nome' => 'Corretiva']);

        $this->actingAs($this->user)
            ->get(route('tipos-checklists.index', ['q' => 'Prevent']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tipos.data', 1)
                ->where('tipos.data.0.nome', 'Preventiva')
                ->where('filtros.q', 'Prevent')
            );
    }

    private function criarTipo(array $atributos = []): TipoAtivo
    {
        return TipoAtivo::create([
            'area_id' => $this->area->id,
            'nome' => 'Tipo de teste',
            ...$atributos,
        ]);
    }

    /**
     * Cria um ativo usando os dados padrão do teste.
     *
     * @param  array<string, mixed>  $atributos
     */
    private function criarAtivo(TipoAtivo $tipo, array $atributos = []): Ativo
    {
        return Ativo::create([
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Ativo de teste',
            'propriedade' => 'proprio',
            ...$atributos,
        ]);
    }
}
