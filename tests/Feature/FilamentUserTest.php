<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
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
