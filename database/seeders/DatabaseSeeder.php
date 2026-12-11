<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Papéis e permissões do Filament Shield.
        $this->call(ShieldSeeder::class);

        // Áreas, unidades e setores de atendimento.
        $this->call(EstruturaSeeder::class);

        // Tipos de ativo, ativos, materiais e definições de problema.
        $this->call(CadastrosSeeder::class);

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrador Tichama',
                'email' => 'admin@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $admin->syncRoles(['super_admin']);

        $usuario = User::updateOrCreate(
            ['username' => 'usuario'],
            [
                'name' => 'Usuário Demonstração',
                'email' => 'usuario@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $usuario->syncRoles(['usuario']);

        $tecnico = User::updateOrCreate(
            ['username' => 'tecnico'],
            [
                'name' => 'Técnico de TI',
                'email' => 'tecnico@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
                'area_id' => Area::where('slug', 'ti')->value('id'),
            ],
        );

        $tecnico->syncRoles(['tecnico']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
