<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcessoItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_defaults_define_the_items_of_each_role(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');
        $tecnico = $this->criarUsuarioComPapel('tecnico');

        $this->assertTrue($usuario->podeAcessarItem('chamados'));
        $this->assertFalse($usuario->podeAcessarItem('atendimentos'));
        $this->assertFalse($usuario->podeAcessarItem('ativos'));
        $this->assertFalse($usuario->podeAcessarItem('checklists'));

        $this->assertTrue($tecnico->podeAcessarItem('chamados'));
        $this->assertTrue($tecnico->podeAcessarItem('atendimentos'));
        $this->assertTrue($tecnico->podeAcessarItem('checklists'));
        $this->assertFalse($tecnico->podeAcessarItem('ativos'));
    }

    public function test_user_without_roles_has_access_to_every_item(): void
    {
        $user = User::factory()->create();

        foreach (['chamados', 'atendimentos', 'ativos', 'materiais', 'definicoes', 'unidades', 'setores', 'checklists'] as $item) {
            $this->assertTrue($user->podeAcessarItem($item), "Esperava acesso ao item {$item}.");
        }
    }

    public function test_explicit_access_list_overrides_role_defaults(): void
    {
        $user = $this->criarUsuarioComPapel('usuario', ['acessos' => ['ativos']]);

        $this->assertTrue($user->podeAcessarItem('ativos'));
        $this->assertFalse($user->podeAcessarItem('chamados'));
        $this->assertSame(['chamados'], array_keys($user->modulosPermitidos()));
    }

    public function test_empty_explicit_access_list_removes_all_access(): void
    {
        $user = $this->criarUsuarioComPapel('usuario', ['acessos' => []]);

        $this->assertSame([], $user->acessosPermitidos());
        $this->assertSame([], $user->modulosPermitidos());

        $this->actingAs($user)
            ->get(route('chamados.index'))
            ->assertForbidden();
    }

    public function test_usuario_cannot_reach_management_items(): void
    {
        $user = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($user)->get(route('chamados.index'))->assertOk();
        $this->actingAs($user)->get(route('chamados.create'))->assertOk();

        $this->actingAs($user)->get(route('ativos.index'))->assertForbidden();
        $this->actingAs($user)->get(route('materiais.index'))->assertForbidden();
        $this->actingAs($user)->get(route('definicoes.index'))->assertForbidden();
        $this->actingAs($user)->get(route('unidades.index'))->assertForbidden();
        $this->actingAs($user)->get(route('setores.index'))->assertForbidden();
        $this->actingAs($user)->get(route('checklists.index'))->assertForbidden();
    }

    public function test_tecnico_can_reach_chamados_and_checklists_but_not_cadastros(): void
    {
        $user = $this->criarUsuarioComPapel('tecnico');

        $this->actingAs($user)->get(route('chamados.index'))->assertOk();
        $this->actingAs($user)->get(route('checklists.index'))->assertOk();

        $this->actingAs($user)->get(route('ativos.index'))->assertForbidden();
        $this->actingAs($user)->get(route('unidades.index'))->assertForbidden();
    }

    public function test_atendimentos_only_user_can_list_chamados_but_not_open_them(): void
    {
        $user = $this->criarUsuarioComPapel('tecnico', ['acessos' => ['atendimentos']]);

        $this->actingAs($user)->get(route('chamados.index'))->assertOk();
        $this->actingAs($user)->get(route('chamados.create'))->assertForbidden();
    }

    public function test_ativos_only_user_enters_the_module_directly_on_its_item(): void
    {
        $user = $this->criarUsuarioComPapel('usuario', ['acessos' => ['ativos']]);

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('ativos.index'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_menu_reflects_the_effective_items(): void
    {
        $user = $this->criarUsuarioComPapel('usuario', ['acessos' => ['ativos']]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', ['ativos'])
            );
    }

    public function test_menu_shows_cadastros_only_for_permitted_items(): void
    {
        $semCadastros = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($semCadastros)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', ['chamados'])
            );

        $comCadastros = $this->criarUsuarioComPapel('admin', [
            'acessos' => ['chamados', 'unidades'],
        ]);

        $this->actingAs($comCadastros)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', ['chamados', 'unidades'])
            );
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
