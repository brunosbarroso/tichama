<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Unidade;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_without_email_with_contact_fields(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $unidade = Unidade::create(['nome' => 'HFM']);
        $setor = $unidade->setores()->create(['nome' => 'Pediatria']);
        $papel = Role::findOrCreate('usuario', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Usuário Sem E-mail',
                'username' => 'sememail',
                'email' => null,
                'celular' => '11987654321',
                'password' => 'password',
                'roles' => [$papel->id],
                'unidade_id' => $unidade->id,
                'setor_id' => $setor->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'Usuário Sem E-mail',
            'username' => 'sememail',
            'email' => null,
            'celular' => '11987654321',
            'unidade_id' => $unidade->id,
            'setor_id' => $setor->id,
        ]);
    }

    public function test_admin_can_mark_unidades_that_user_can_view(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $hfm = Unidade::create(['nome' => 'HFM']);
        $filial = Unidade::create(['nome' => 'Filial']);
        $papel = Role::findOrCreate('usuario', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Usuário Multunidade',
                'username' => 'multunidade',
                'email' => null,
                'password' => 'password',
                'roles' => [$papel->id],
                'unidadesVisualizaveis' => [$hfm->id, $filial->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('username', 'multunidade')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$hfm->id, $filial->id],
            $user->unidadesVisualizaveis()->pluck('unidades.id')->all(),
        );
    }

    public function test_admin_can_update_unidades_that_user_can_view(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $hfm = Unidade::create(['nome' => 'HFM']);
        $filial = Unidade::create(['nome' => 'Filial']);
        $papel = Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create([
            'name' => 'Usuário Editável',
            'username' => 'editavel',
            'email' => null,
        ]);
        $user->assignRole($papel);
        $user->unidadesVisualizaveis()->sync([$hfm->id]);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertFormSet([
                'unidadesVisualizaveis' => [$hfm->id],
            ])
            ->fillForm([
                'unidadesVisualizaveis' => [$filial->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            [$filial->id],
            $user->fresh()->unidadesVisualizaveis()->pluck('unidades.id')->all(),
        );
    }

    public function test_admin_can_assign_accesses_to_user(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $papel = Role::findOrCreate('usuario', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Usuário Com Checklist',
                'username' => 'usuariochecklist',
                'email' => null,
                'password' => 'password',
                'roles' => [$papel->id],
                'acessos' => ['checklists'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('username', 'usuariochecklist')->firstOrFail();

        $this->assertSame(['checklists'], $user->acessos);
        $this->assertSame(['checklist'], array_keys($user->modulosPermitidos()));
    }

    public function test_edit_form_prefills_effective_accesses_when_none_are_set(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $papel = Role::findOrCreate('usuario', 'web');

        $user = User::factory()->create([
            'name' => 'Usuário Sem Acessos Explícitos',
            'username' => 'semacessos',
            'email' => null,
            'acessos' => null,
        ]);
        $user->assignRole($papel);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertFormSet([
                'acessos' => ['chamados'],
            ]);
    }

    public function test_celular_must_have_10_or_11_digits(): void
    {
        Filament::setCurrentPanel('admin');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $papel = Role::findOrCreate('usuario', 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Celular Inválido',
                'username' => 'celularinvalido',
                'celular' => '123',
                'password' => 'password',
                'roles' => [$papel->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['celular']);
    }
}
