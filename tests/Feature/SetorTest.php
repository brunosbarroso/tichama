<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetorTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Unidade $unidade;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->unidade = Unidade::create(['nome' => 'HFM']);
    }

    public function test_guests_cannot_manage_setores(): void
    {
        $this->get(route('setores.index'))->assertRedirect(route('login'));
        $this->getJson(route('unidades.setores', $this->unidade))->assertUnauthorized();
    }

    public function test_setor_can_be_created_updated_and_deleted(): void
    {
        $response = $this->actingAs($this->user)->post(route('setores.store'), [
            'unidade_id' => $this->unidade->id,
            'nome' => 'UTI',
        ]);

        $response->assertRedirect(route('setores.index'));
        $this->assertDatabaseHas('setores', [
            'unidade_id' => $this->unidade->id,
            'nome' => 'UTI',
        ]);

        $setor = Setor::firstOrFail();

        $this->actingAs($this->user)
            ->put(route('setores.update', $setor), [
                'unidade_id' => $this->unidade->id,
                'nome' => 'UTI Adulto',
            ])
            ->assertRedirect(route('setores.index'));

        $this->assertDatabaseHas('setores', ['id' => $setor->id, 'nome' => 'UTI Adulto']);

        $this->actingAs($this->user)
            ->delete(route('setores.destroy', $setor))
            ->assertRedirect(route('setores.index'));

        $this->assertDatabaseCount('setores', 0);
    }

    public function test_setor_nome_is_unique_within_the_unidade(): void
    {
        $this->unidade->setores()->create(['nome' => 'UTI']);

        $response = $this->actingAs($this->user)
            ->from(route('setores.create'))
            ->post(route('setores.store'), [
                'unidade_id' => $this->unidade->id,
                'nome' => 'UTI',
            ]);

        $response->assertRedirect(route('setores.create'));
        $response->assertSessionHasErrors('nome');

        $this->assertDatabaseCount('setores', 1);
    }

    public function test_same_setor_nome_is_allowed_in_another_unidade(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Outra unidade']);
        $this->unidade->setores()->create(['nome' => 'Recepção']);

        $this->actingAs($this->user)
            ->post(route('setores.store'), [
                'unidade_id' => $outraUnidade->id,
                'nome' => 'Recepção',
            ])
            ->assertRedirect(route('setores.index'));

        $this->assertDatabaseCount('setores', 2);
    }

    public function test_setor_with_chamados_cannot_be_deleted(): void
    {
        $setor = $this->unidade->setores()->create(['nome' => 'UTI']);
        $area = Area::create(['nome' => 'TI', 'slug' => 'ti']);

        $this->user->chamados()->create([
            'area_id' => $area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $setor->id,
            'titulo' => 'Chamado',
            'descricao' => 'Descrição',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        $this->actingAs($this->user)
            ->delete(route('setores.destroy', $setor))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('setores', ['id' => $setor->id]);
    }

    public function test_setores_json_endpoint_returns_only_that_unidade_setores(): void
    {
        $this->unidade->setores()->create(['nome' => 'Pediatria']);
        $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);

        $outraUnidade = Unidade::create(['nome' => 'Outra unidade']);
        $outraUnidade->setores()->create(['nome' => 'Recepção']);

        $this->actingAs($this->user)
            ->getJson(route('unidades.setores', $this->unidade))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['nome' => 'Pediatria'])
            ->assertJsonFragment(['nome' => 'Pronto Socorro'])
            ->assertJsonMissing(['nome' => 'Recepção']);
    }
}
