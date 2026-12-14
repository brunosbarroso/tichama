<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Modules\Chamados\Models\Ativo;
use App\Modules\Chamados\Models\Material;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Database\Seeder;

class CadastrosSeeder extends Seeder
{
    /**
     * Seed asset types, assets, materials and problem definitions.
     */
    public function run(): void
    {
        $tipos = [
            'ti' => ['Computador', 'Impressora', 'Monitor'],
            'ar-condicionado' => ['Ar-condicionado', 'Split'],
            'manutencao' => ['Mobiliário', 'Equipamento médico', 'Instalação elétrica'],
        ];

        foreach ($tipos as $slug => $nomes) {
            $area = Area::where('slug', $slug)->first();

            if (! $area) {
                continue;
            }

            foreach ($nomes as $nome) {
                $area->tiposAtivos()->firstOrCreate(['nome' => $nome]);
            }
        }

        $materiais = [
            ['nome' => 'Cabo de rede', 'unidade_medida' => 'm', 'descricao' => 'Cabo de rede cat. 6.'],
            ['nome' => 'Conector RJ45', 'unidade_medida' => 'un', 'descricao' => 'Conector para cabo de rede.'],
            ['nome' => 'Toner', 'unidade_medida' => 'un', 'descricao' => 'Cartucho de toner compatível com impressoras.'],
            ['nome' => 'Filtro de ar', 'unidade_medida' => 'un', 'descricao' => 'Filtro para split/ar-condicionado.'],
            ['nome' => 'Gás refrigerante', 'unidade_medida' => 'kg', 'descricao' => 'Gás para recarga de ar-condicionado.'],
            ['nome' => 'Fita isolante', 'unidade_medida' => 'un', 'descricao' => 'Fita isolante elétrica.'],
            ['nome' => 'Parafuso', 'unidade_medida' => 'un', 'descricao' => 'Parafuso para fixação em geral.'],
            ['nome' => 'Tinta acrílica', 'unidade_medida' => 'L', 'descricao' => 'Tinta para retoques de pintura.'],
        ];

        foreach ($materiais as $material) {
            Material::firstOrCreate(['nome' => $material['nome']], $material);
        }

        // Toner é o material recomendado para o tipo de ativo Impressora (área TI).
        $toner = Material::where('nome', 'Toner')->first();
        $impressora = Area::where('slug', 'ti')
            ->first()
            ?->tiposAtivos()
            ->where('nome', 'Impressora')
            ->first();

        if ($toner && $impressora) {
            $toner->tiposAtivos()->syncWithoutDetaching([$impressora->id]);
        }

        $definicoes = [
            'ti' => [
                'Falha de hardware',
                'Falha de software',
                'Problema de rede',
                'Instalação ou configuração',
            ],
            'ar-condicionado' => [
                'Falta de gás',
                'Filtro sujo',
                'Falha elétrica',
                'Compressor com defeito',
            ],
            'manutencao' => [
                'Infiltração',
                'Instalação elétrica',
                'Problema hidráulico',
                'Mobiliário danificado',
            ],
        ];

        foreach ($definicoes as $slug => $nomes) {
            $area = Area::where('slug', $slug)->first();

            if (! $area) {
                continue;
            }

            foreach ($nomes as $nome) {
                $area->definicoesProblemas()->firstOrCreate(['nome' => $nome]);
            }
        }

        $tiposChecklist = [
            'Inspeção preventiva',
            'Rotina diária',
            'Manutenção corretiva',
            'Acompanhamento de chamado',
        ];

        foreach ($tiposChecklist as $nome) {
            TipoChecklist::firstOrCreate(['nome' => $nome]);
        }

        $this->seedAtivosDemo();
    }

    /**
     * Cria alguns ativos de demonstração vinculados às áreas e locais existentes.
     */
    private function seedAtivosDemo(): void
    {
        $hfm = Unidade::where('nome', 'HFM')->first();

        if (! $hfm) {
            return;
        }

        $ativos = [
            [
                'area' => 'ti',
                'tipo' => 'Computador',
                'setor' => 'Pronto Socorro',
                'descricao' => 'Computador da recepção',
                'propriedade' => 'proprio',
                'data_garantia' => '2027-01-31',
            ],
            [
                'area' => 'ti',
                'tipo' => 'Impressora',
                'setor' => 'Pediatria',
                'descricao' => 'Impressora Brother L3440',
                'propriedade' => 'alugado',
                'data_garantia' => '2026-12-31',
            ],
            [
                'area' => 'ar-condicionado',
                'tipo' => 'Ar-condicionado',
                'setor' => 'UTI',
                'descricao' => 'Ar-condicionado da UTI',
                'propriedade' => 'proprio',
                'data_garantia' => '2027-06-30',
            ],
            [
                'area' => 'manutencao',
                'tipo' => 'Mobiliário',
                'setor' => 'Pediatria',
                'descricao' => 'Cadeira de espera da Pediatria',
                'propriedade' => 'proprio',
                'data_garantia' => null,
            ],
        ];

        foreach ($ativos as $dados) {
            $area = Area::where('slug', $dados['area'])->first();
            $tipo = $area?->tiposAtivos()->where('nome', $dados['tipo'])->first();
            $setor = Setor::where('unidade_id', $hfm->id)->where('nome', $dados['setor'])->first();

            if (! $area || ! $tipo || ! $setor) {
                continue;
            }

            Ativo::updateOrCreate(
                ['descricao' => $dados['descricao']],
                [
                    'area_id' => $area->id,
                    'tipo_ativo_id' => $tipo->id,
                    'unidade_id' => $hfm->id,
                    'setor_id' => $setor->id,
                    'propriedade' => $dados['propriedade'],
                    'data_garantia' => $dados['data_garantia'],
                ],
            );
        }
    }
}
