<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnidadeTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guests_cannot_manage_unidades(): void
    {
        $this->get(route('unidades.index'))->assertRedirect(route('login'));
        $this->post(route('unidades.store'), ['nome' => 'HFM'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('unidades', 0);
    }

    public function test_unidade_can_be_created_updated_and_deleted(): void
    {
        $response = $this->actingAs($this->user)->post(route('unidades.store'), [
            'nome' => 'HFM',
        ]);

        $response->assertRedirect(route('unidades.index'));
        $this->assertDatabaseHas('unidades', ['nome' => 'HFM']);

        $unidade = Unidade::firstOrFail();

        $response = $this->actingAs($this->user)->put(route('unidades.update', $unidade), [
            'nome' => 'HFM Centro',
        ]);

        $response->assertRedirect(route('unidades.index'));
        $this->assertDatabaseHas('unidades', ['id' => $unidade->id, 'nome' => 'HFM Centro']);

        $this->actingAs($this->user)
            ->delete(route('unidades.destroy', $unidade))
            ->assertRedirect(route('unidades.index'));

        $this->assertDatabaseCount('unidades', 0);
    }

    public function test_unidade_nome_must_be_unique(): void
    {
        Unidade::create(['nome' => 'HFM']);

        $response = $this->actingAs($this->user)
            ->from(route('unidades.create'))
            ->post(route('unidades.store'), ['nome' => 'HFM']);

        $response->assertRedirect(route('unidades.create'));
        $response->assertSessionHasErrors('nome');

        $this->assertDatabaseCount('unidades', 1);
    }

    public function test_unidade_with_setores_cannot_be_deleted(): void
    {
        $unidade = Unidade::create(['nome' => 'HFM']);
        $unidade->setores()->create(['nome' => 'UTI']);

        $this->actingAs($this->user)
            ->delete(route('unidades.destroy', $unidade))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('unidades', ['id' => $unidade->id]);
    }

    public function test_unidade_with_chamados_cannot_be_deleted(): void
    {
        $unidade = Unidade::create(['nome' => 'HFM']);
        $setor = $unidade->setores()->create(['nome' => 'UTI']);
        $area = Area::create(['nome' => 'TI', 'slug' => 'ti']);

        $this->user->chamados()->create([
            'area_id' => $area->id,
            'unidade_id' => $unidade->id,
            'setor_id' => $setor->id,
            'titulo' => 'Chamado',
            'descricao' => 'Descrição',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        $this->actingAs($this->user)
            ->delete(route('unidades.destroy', $unidade))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('unidades', ['id' => $unidade->id]);
    }
}
