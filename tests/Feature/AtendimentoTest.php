<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Actions\IniciarAtendimento;
use App\Modules\Chamados\Models\Atendimento;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Chamados\Models\DefinicaoProblema;
use App\Modules\Chamados\Models\Material;
use App\Modules\Chamados\Models\TipoAtivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AtendimentoTest extends TestCase
{
    use RefreshDatabase;

    protected User $solicitante;

    protected User $tecnico;

    protected User $outroTecnico;

    protected Area $area;

    protected Area $outraArea;

    protected Chamado $chamado;

    protected DefinicaoProblema $definicao;

    protected Material $material;

    protected Unidade $unidade;

    protected Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('tecnico', 'web');

        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->outraArea = Area::create(['nome' => 'Manutenção', 'slug' => 'manutencao']);

        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);

        $this->solicitante = User::factory()->create();

        $this->tecnico = User::factory()->create(['area_id' => $this->area->id]);
        $this->tecnico->assignRole('tecnico');

        $this->outroTecnico = User::factory()->create(['area_id' => $this->outraArea->id]);
        $this->outroTecnico->assignRole('tecnico');

        $this->chamado = $this->solicitante->chamados()->create([
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Computador não liga',
            'descricao' => 'O computador da recepção não liga.',
            'prioridade' => 'alta',
            'status' => 'aberto',
        ]);

        $this->definicao = DefinicaoProblema::create([
            'area_id' => $this->area->id,
            'nome' => 'Falha de hardware',
        ]);

        $this->material = Material::create([
            'nome' => 'Cabo de rede',
            'unidade_medida' => 'm',
        ]);
    }

    public function test_guests_are_redirected_from_attendance(): void
    {
        $this->get(route('atendimentos.create', $this->chamado))->assertRedirect(route('login'));

        $this->post(route('atendimentos.store', $this->chamado), [])
            ->assertRedirect(route('login'));
    }

    public function test_user_without_the_tecnico_role_cannot_attend(): void
    {
        $this->actingAs($this->solicitante)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertForbidden();

        $this->actingAs($this->solicitante)
            ->post(route('atendimentos.store', $this->chamado), $this->dadosAtendimento())
            ->assertForbidden();

        $this->assertDatabaseCount('atendimentos', 0);
    }

    public function test_tecnico_from_another_area_cannot_attend(): void
    {
        $this->actingAs($this->outroTecnico)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertForbidden();

        $this->actingAs($this->outroTecnico)
            ->post(route('atendimentos.store', $this->chamado), $this->dadosAtendimento())
            ->assertForbidden();

        $this->assertDatabaseCount('atendimentos', 0);
    }

    public function test_start_checks_current_database_state_even_with_stale_model(): void
    {
        $stale = clone $this->chamado;
        $this->actingAs($this->tecnico)->post(route('chamados.atendimento.iniciar', $this->chamado))->assertSessionHas('success');
        $this->outroTecnico->update(['area_id' => $this->tecnico->area_id]);
        try {
            app(IniciarAtendimento::class)->executar($stale, $this->outroTecnico, $this->outroTecnico);
            $this->fail('A segunda atribuição deveria ser rejeitada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tecnico_id', $exception->errors());
        }
        $this->assertEquals($this->tecnico->id, $stale->refresh()->tecnico_id);
        $this->assertSame(1, $stale->historicos()->where('tipo', 'inicio')->count());
    }

    public function test_second_start_cannot_overwrite_the_assigned_technician(): void
    {
        $url = route('chamados.atendimento.iniciar', $this->chamado);
        $this->actingAs($this->tecnico)->post($url)->assertSessionHas('success');
        $this->outroTecnico->update(['area_id' => $this->tecnico->area_id]);
        $this->actingAs($this->outroTecnico)->post($url)->assertForbidden();
        $this->assertEquals($this->tecnico->id, $this->chamado->refresh()->tecnico_id);
        $this->assertSame(1, $this->chamado->historicos()->where('tipo', 'inicio')->count());
    }

    public function test_tecnico_can_put_chamado_em_atendimento_without_form_and_is_designated(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('chamados.atendimento.iniciar', $this->chamado))
            ->assertRedirect(route('chamados.show', $this->chamado))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('chamados', [
            'id' => $this->chamado->id,
            'status' => 'em_andamento',
            'tecnico_id' => $this->tecnico->id,
        ]);

        $this->assertDatabaseCount('atendimentos', 0);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $this->chamado->id,
            'user_id' => $this->tecnico->id,
            'tipo' => 'inicio',
            'descricao' => 'Técnico '.$this->tecnico->name.' assumiu o chamado.',
        ]);
    }

    public function test_tecnico_from_another_area_cannot_put_chamado_em_atendimento(): void
    {
        $this->actingAs($this->outroTecnico)
            ->post(route('chamados.atendimento.iniciar', $this->chamado))
            ->assertForbidden();

        $this->assertDatabaseHas('chamados', [
            'id' => $this->chamado->id,
            'status' => 'aberto',
            'tecnico_id' => null,
        ]);
    }

    public function test_admin_and_super_admin_can_designate_tecnico_when_starting_atendimento(): void
    {
        foreach (['admin', 'super_admin'] as $papel) {
            $chamado = $this->solicitante->chamados()->create([
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Chamado '.$papel,
                'descricao' => 'Descrição.',
                'prioridade' => 'media',
                'status' => 'aberto',
            ]);

            $gestor = User::factory()->create();
            Role::findOrCreate($papel, 'web');
            $gestor->assignRole($papel);

            $this->actingAs($gestor)
                ->post(route('chamados.atendimento.iniciar', $chamado), [
                    'tecnico_id' => $this->tecnico->id,
                ])
                ->assertRedirect(route('chamados.show', $chamado))
                ->assertSessionHas('success');

            $this->assertDatabaseHas('chamados', [
                'id' => $chamado->id,
                'status' => 'em_andamento',
                'tecnico_id' => $this->tecnico->id,
            ]);

            $this->assertDatabaseCount('atendimentos', 0);

            $this->assertDatabaseHas('chamado_historicos', [
                'chamado_id' => $chamado->id,
                'tipo' => 'inicio',
                'descricao' => 'Chamado colocado em atendimento. Técnico designado: '.$this->tecnico->name.'.',
            ]);
        }
    }

    public function test_designated_tecnico_must_belong_to_the_chamado_area(): void
    {
        $admin = User::factory()->create();
        Role::findOrCreate('admin', 'web');
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->from(route('chamados.show', $this->chamado))
            ->post(route('chamados.atendimento.iniciar', $this->chamado), [
                'tecnico_id' => $this->outroTecnico->id,
            ])
            ->assertRedirect(route('chamados.show', $this->chamado))
            ->assertSessionHasErrors('tecnico_id');

        $this->assertDatabaseHas('chamados', [
            'id' => $this->chamado->id,
            'status' => 'aberto',
            'tecnico_id' => null,
        ]);
    }

    public function test_chamado_already_em_atendimento_cannot_be_started_again(): void
    {
        $this->iniciarAtendimento();

        $this->actingAs($this->tecnico)
            ->post(route('chamados.atendimento.iniciar', $this->chamado))
            ->assertForbidden();
    }

    public function test_only_designated_tecnico_can_register_final_attendance(): void
    {
        $this->iniciarAtendimento();

        $this->actingAs($this->outroTecnico)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertForbidden();

        $this->actingAs($this->outroTecnico)
            ->post(route('atendimentos.store', $this->chamado), $this->dadosAtendimento())
            ->assertForbidden();

        $this->assertDatabaseCount('atendimentos', 0);
    }

    public function test_tecnico_sees_only_definitions_of_the_chamado_area(): void
    {
        $this->iniciarAtendimento();

        DefinicaoProblema::create([
            'area_id' => $this->outraArea->id,
            'nome' => 'Definição de outra área',
        ]);

        $this->actingAs($this->tecnico)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Atendimentos/Create')
                ->has('definicoes', 1)
                ->where('definicoes.0.nome', 'Falha de hardware')
            );
    }

    public function test_tecnico_sees_recommended_materials_for_the_asset_type(): void
    {
        $this->iniciarAtendimento();

        $tipo = TipoAtivo::create([
            'area_id' => $this->area->id,
            'nome' => 'Impressora',
        ]);

        $this->material->update(['nome' => 'Toner']);
        $this->material->tiposAtivos()->attach($tipo->id);

        $ativo = Ativo::create([
            'area_id' => $this->area->id,
            'tipo_ativo_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'descricao' => 'Impressora da recepção',
        ]);

        $this->chamado->update(['ativo_id' => $ativo->id]);

        $this->actingAs($this->tecnico)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Atendimentos/Create')
                ->where('tipoAtivoId', $tipo->id)
                ->where('chamado.ativo.tipo_ativo.nome', 'Impressora')
                ->where('materiais.0.nome', 'Toner')
                ->where('materiais.0.recomendado', true)
            );
    }

    public function test_tecnico_can_register_attendance_and_conclude_the_chamado(): void
    {
        $this->iniciarAtendimento();

        $response = $this->actingAs($this->tecnico)
            ->post(route('atendimentos.store', $this->chamado), [
                ...$this->dadosAtendimento(),
                'materiais' => [$this->material->id => 2.5],
            ]);

        $response->assertRedirect(route('chamados.show', $this->chamado));

        $atendimento = Atendimento::firstOrFail();

        $this->assertDatabaseHas('atendimentos', [
            'id' => $atendimento->id,
            'chamado_id' => $this->chamado->id,
            'tecnico_id' => $this->tecnico->id,
            'definicao_problema_id' => $this->definicao->id,
            'descricao_situacao' => 'Computador sem sinal de energia.',
            'descricao_problema' => 'Fonte queimada, substituída.',
        ]);

        $this->assertDatabaseHas('atendimento_material', [
            'atendimento_id' => $atendimento->id,
            'material_id' => $this->material->id,
            'quantidade' => 2.5,
        ]);

        $this->assertDatabaseHas('chamados', [
            'id' => $this->chamado->id,
            'status' => 'concluido',
        ]);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $this->chamado->id,
            'user_id' => $this->tecnico->id,
            'tipo' => 'tecnico',
            'descricao' => 'Técnico '.$this->tecnico->name.' cadastrado no chamado.',
        ]);
    }

    public function test_attendance_ignores_materials_with_zero_quantity(): void
    {
        $this->iniciarAtendimento();

        $outroMaterial = Material::create([
            'nome' => 'Conector RJ45',
            'unidade_medida' => 'un',
        ]);

        $this->actingAs($this->tecnico)->post(route('atendimentos.store', $this->chamado), [
            ...$this->dadosAtendimento(),
            'materiais' => [
                $this->material->id => 1,
                $outroMaterial->id => 0,
            ],
        ])->assertRedirect(route('chamados.show', $this->chamado));

        $this->assertDatabaseCount('atendimento_material', 1);
        $this->assertDatabaseHas('atendimento_material', [
            'material_id' => $this->material->id,
        ]);
        $this->assertDatabaseMissing('atendimento_material', [
            'material_id' => $outroMaterial->id,
        ]);
    }

    public function test_definicao_from_another_area_is_rejected(): void
    {
        $this->iniciarAtendimento();

        $definicaoOutraArea = DefinicaoProblema::create([
            'area_id' => $this->outraArea->id,
            'nome' => 'Definição de outra área',
        ]);

        $this->actingAs($this->tecnico)
            ->from(route('atendimentos.create', $this->chamado))
            ->post(route('atendimentos.store', $this->chamado), [
                ...$this->dadosAtendimento(),
                'definicao_problema_id' => $definicaoOutraArea->id,
            ])
            ->assertRedirect(route('atendimentos.create', $this->chamado))
            ->assertSessionHasErrors('definicao_problema_id');

        $this->assertDatabaseCount('atendimentos', 0);
    }

    public function test_chamado_with_attendance_cannot_be_attended_again(): void
    {
        $this->iniciarAtendimento();

        $this->actingAs($this->tecnico)->post(route('atendimentos.store', $this->chamado), [
            ...$this->dadosAtendimento(),
        ])->assertRedirect(route('chamados.show', $this->chamado));

        $this->actingAs($this->tecnico)
            ->get(route('atendimentos.create', $this->chamado))
            ->assertRedirect(route('chamados.show', $this->chamado))
            ->assertSessionHas('error');

        $this->actingAs($this->tecnico)
            ->post(route('atendimentos.store', $this->chamado), [
                ...$this->dadosAtendimento(),
            ])
            ->assertRedirect(route('chamados.show', $this->chamado))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('atendimentos', 1);
    }

    public function test_chamado_show_displays_attendance_details(): void
    {
        $this->iniciarAtendimento();

        $this->actingAs($this->tecnico)->post(route('atendimentos.store', $this->chamado), [
            ...$this->dadosAtendimento(),
            'materiais' => [$this->material->id => 3],
        ]);

        $this->actingAs($this->solicitante)
            ->get(route('chamados.show', $this->chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('chamado.atendimento.tecnico.name', $this->tecnico->name)
                ->where('chamado.atendimento.definicao_problema.nome', 'Falha de hardware')
                ->where('chamado.atendimento.descricao_situacao', 'Computador sem sinal de energia.')
                ->where('chamado.atendimento.materiais.0.nome', 'Cabo de rede')
                ->where('chamado.historicos', fn ($historicos) => collect($historicos)
                    ->contains('descricao', 'Técnico '.$this->tecnico->name.' cadastrado no chamado.'))
            );
    }

    private function iniciarAtendimento(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('chamados.atendimento.iniciar', $this->chamado))
            ->assertRedirect(route('chamados.show', $this->chamado));
    }

    /**
     * Dados válidos para registrar um atendimento.
     *
     * @return array<string, mixed>
     */
    private function dadosAtendimento(): array
    {
        return [
            'definicao_problema_id' => $this->definicao->id,
            'descricao_situacao' => 'Computador sem sinal de energia.',
            'descricao_problema' => 'Fonte queimada, substituída.',
        ];
    }
}
