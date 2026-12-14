<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TipoChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected User $tecnico;

    protected Area $area;

    protected Unidade $unidade;

    protected Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
        $this->tecnico = $this->criarUsuarioComPapel('tecnico');
    }

    public function test_guests_cannot_manage_tipos_checklists(): void
    {
        $this->get(route('tipos-checklists.index'))->assertRedirect(route('login'));
        $this->get(route('tipos-checklists.create'))->assertRedirect(route('login'));
        $this->post(route('tipos-checklists.store'), ['nome' => 'Preventiva'])->assertRedirect(route('login'));
    }

    public function test_usuario_role_cannot_manage_tipos_checklists(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('tipos-checklists.index'))
            ->assertForbidden();
    }

    public function test_tipo_checklist_crud_works(): void
    {
        $this->actingAs($this->tecnico)
            ->get(route('tipos-checklists.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('TiposChecklists/Create'));

        $this->actingAs($this->tecnico)
            ->post(route('tipos-checklists.store'), ['nome' => 'Inspeção preventiva'])
            ->assertRedirect(route('tipos-checklists.index'));

        $tipo = TipoChecklist::firstOrFail();

        $this->actingAs($this->tecnico)
            ->get(route('tipos-checklists.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TiposChecklists/Index')
                ->where('tipos.data.0.nome', 'Inspeção preventiva')
            );

        $this->actingAs($this->tecnico)
            ->get(route('tipos-checklists.edit', $tipo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TiposChecklists/Edit')
                ->where('tipoChecklist.id', $tipo->id)
            );

        $this->actingAs($this->tecnico)
            ->put(route('tipos-checklists.update', $tipo), ['nome' => 'Rotina diária'])
            ->assertRedirect(route('tipos-checklists.index'));

        $this->assertDatabaseHas('tipos_checklists', [
            'id' => $tipo->id,
            'nome' => 'Rotina diária',
        ]);

        $this->actingAs($this->tecnico)
            ->delete(route('tipos-checklists.destroy', $tipo))
            ->assertRedirect(route('tipos-checklists.index'));

        $this->assertDatabaseMissing('tipos_checklists', ['id' => $tipo->id]);
    }

    public function test_tipo_checklist_nome_must_be_unique(): void
    {
        TipoChecklist::create(['nome' => 'Inspeção preventiva']);

        $this->actingAs($this->tecnico)
            ->post(route('tipos-checklists.store'), ['nome' => 'Inspeção preventiva'])
            ->assertSessionHasErrors('nome');
    }

    public function test_tipo_checklist_with_checklists_cannot_be_deleted(): void
    {
        $tipo = TipoChecklist::create(['nome' => 'Inspeção preventiva']);

        $this->tecnico->checklists()->create([
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $tipo->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Checklist vinculado',
            'status' => 'aberto',
        ]);

        $this->actingAs($this->tecnico)
            ->delete(route('tipos-checklists.destroy', $tipo))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tipos_checklists', ['id' => $tipo->id]);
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
