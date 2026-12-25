<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Unidade;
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
                'acessos' => ['chamados', 'atendimentos', 'ativos', 'materiais', 'definicoes', 'unidades', 'setores', 'checklists'],
            ],
        );

        $admin->syncRoles(['super_admin']);

        $hfm = Unidade::where('nome', 'HFM')->first();
        $pediatria = $hfm?->setores()->where('nome', 'Pediatria')->first();

        $usuario = User::updateOrCreate(
            ['username' => 'usuario'],
            [
                'name' => 'Usuário Demonstração',
                'email' => 'usuario@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
                'unidade_id' => $hfm?->id,
                'setor_id' => $pediatria?->id,
                'acessos' => ['chamados'],
            ],
        );

        $usuario->syncRoles(['usuario']);

        if ($hfm) {
            $usuario->unidadesVisualizaveis()->sync([$hfm->id]);
        }

        $tecnico = User::updateOrCreate(
            ['username' => 'tecnico'],
            [
                'name' => 'Técnico de TI',
                'email' => 'tecnico@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
                'area_id' => Area::where('slug', 'ti')->value('id'),
                'acessos' => ['chamados', 'atendimentos', 'checklists'],
            ],
        );

        $tecnico->syncRoles(['tecnico']);

        $supervisor = User::updateOrCreate(
            ['username' => 'supervisor'],
            [
                'name' => 'Supervisor Demonstração',
                'email' => 'supervisor@tichama.local',
                'password' => 'password',
                'email_verified_at' => now(),
                'acessos' => ['supervisao'],
            ],
        );

        $supervisor->syncRoles(['supervisor']);
        $supervisor->areasSupervisionadas()->sync(
            Area::whereIn('slug', ['ti', 'ar-condicionado'])->pluck('id')->all(),
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
