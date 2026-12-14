<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ModuloTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_module_selection(): void
    {
        $this->get(route('modulos.selecionar'))->assertRedirect(route('login'));
    }

    public function test_user_with_multiple_modules_is_sent_to_module_selection_after_login(): void
    {
        Role::findOrCreate('tecnico', 'web');

        $user = User::factory()->create();
        $user->assignRole('tecnico');

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('modulos.selecionar'));
    }

    public function test_user_with_a_single_module_goes_straight_to_it_after_login(): void
    {
        Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create();
        $user->assignRole('usuario');

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('chamados.index'));
    }

    public function test_user_without_roles_has_access_to_all_modules(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->podeAcessarModulo('chamados'));
        $this->assertTrue($user->podeAcessarModulo('checklist'));
    }

    public function test_user_with_a_single_explicit_module_enters_it_directly_and_has_no_selector(): void
    {
        Role::findOrCreate('tecnico', 'web');

        $user = User::factory()->create(['acessos' => ['checklists']]);
        $user->assignRole('tecnico');

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('checklists.index'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('modulos.disponiveis', 1)
                ->where('modulos.disponiveis.0.key', 'checklist')
            );
    }

    public function test_explicit_modules_override_role_access(): void
    {
        Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create(['acessos' => ['checklists']]);
        $user->assignRole('usuario');

        $this->assertTrue($user->podeAcessarModulo('checklist'));
        $this->assertFalse($user->podeAcessarModulo('chamados'));

        $this->actingAs($user)
            ->get(route('checklists.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('chamados.index'))
            ->assertForbidden();
    }

    public function test_user_with_two_explicit_modules_sees_the_selection_and_selector(): void
    {
        Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create(['acessos' => ['chamados', 'checklists']]);
        $user->assignRole('usuario');

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('modulos.selecionar'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('modulos.disponiveis', 2)
            );
    }

    public function test_unknown_module_keys_are_ignored(): void
    {
        $user = User::factory()->create(['acessos' => ['checklists', 'inexistente']]);

        $this->assertSame(['checklist'], array_keys($user->modulosPermitidos()));
    }

    public function test_module_selection_page_renders_available_modules(): void
    {
        Role::findOrCreate('tecnico', 'web');

        $user = User::factory()->create();
        $user->assignRole('tecnico');

        $this->actingAs($user)
            ->get(route('modulos.selecionar'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modulos/Selecionar')
                ->has('modulos', 2)
                ->where('modulos.0.label', 'Chamados')
                ->where('modulos.1.label', 'Checklists')
            );
    }

    public function test_user_can_switch_to_a_permitted_module(): void
    {
        Role::findOrCreate('tecnico', 'web');

        $user = User::factory()->create();
        $user->assignRole('tecnico');

        $this->actingAs($user)
            ->post(route('modulos.ativar'), ['modulo' => 'checklist'])
            ->assertRedirect(route('checklists.index'))
            ->assertSessionHas('modulo_ativo', 'checklist');
    }

    public function test_user_cannot_switch_to_a_forbidden_module(): void
    {
        Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create();
        $user->assignRole('usuario');

        $this->actingAs($user)
            ->post(route('modulos.ativar'), ['modulo' => 'checklist'])
            ->assertForbidden();
    }
}
