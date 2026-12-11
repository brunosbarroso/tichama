<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Unidade;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EstruturaSeeder extends Seeder
{
    /**
     * Seed the application's areas, units and sectors.
     */
    public function run(): void
    {
        $areas = ['TI', 'Ar Condicionado', 'Manutenção'];

        foreach ($areas as $nome) {
            Area::firstOrCreate(
                ['slug' => Str::slug($nome)],
                ['nome' => $nome],
            );
        }

        $hfm = Unidade::firstOrCreate(['nome' => 'HFM']);

        foreach (['Pronto Socorro', 'Pediatria', 'UTI'] as $nome) {
            $hfm->setores()->firstOrCreate(['nome' => $nome]);
        }
    }
}
