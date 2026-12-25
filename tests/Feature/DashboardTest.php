<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Area $area;

    protected Unidade $unidade;

    protected Setor $setor;

    protected TipoChecklist $tipoChecklist;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('tecnico', 'web');
        Role::findOrCreate('usuario', 'web');

        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
        $this->tipoChecklist = TipoChecklist::create(['nome' => 'Preventiva']);
    }

    public function test_dashboard_exibe_indicadores_de_chamados_e_checklists_para_tecnico(): void
    {
        $tecnico = User::factory()->create([
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
        ]);
        $tecnico->assignRole('tecnico');

        $this->criarChamado($tecnico, 'aberto');
        $this->criarChamado($tecnico, 'em_andamento');
        $this->criarChamado($tecnico, 'concluido');

        $this->criarChecklist($tecnico, 'aberto', null);
        $this->criarChecklist($tecnico, 'aberto', '2020-01-01');
        $this->criarChecklist($tecnico, 'concluido', '2020-01-01');

        $this->actingAs($tecnico)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('indicadores.chamados.total', 3)
                ->where('indicadores.chamados.abertos', 1)
                ->where('indicadores.chamados.em_andamento', 1)
                ->where('indicadores.chamados.concluidos', 1)
                ->where('indicadores.chamados.cancelados', 0)
                ->has('indicadores.chamados.recentes', 3)
                ->where('indicadores.checklists.total', 3)
                ->where('indicadores.checklists.abertos', 2)
                ->where('indicadores.checklists.concluidos', 1)
                ->where('indicadores.checklists.atrasados', 1)
                ->has('indicadores.checklists.recentes', 3)
            );
    }

    public function test_dashboard_respeita_visao_restrita_do_usuario(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Filial']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);
        $outroUsuario = User::factory()->create([
            'unidade_id' => $outraUnidade->id,
            'setor_id' => $outroSetor->id,
        ]);

        $usuario = User::factory()->create([
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'acessos' => ['chamados', 'checklists'],
        ]);
        $usuario->assignRole('usuario');

        $chamadoProprio = $this->criarChamado($usuario, 'aberto');
        $this->criarChamado($outroUsuario, 'aberto');

        $checklistProprio = $this->criarChecklist($usuario, 'em_andamento');
        $this->criarChecklist($outroUsuario, 'aberto');

        $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('indicadores.chamados.total', 1)
                ->where('indicadores.chamados.abertos', 1)
                ->where('indicadores.chamados.recentes.0.id', $chamadoProprio->id)
                ->where('indicadores.checklists.total', 1)
                ->where('indicadores.checklists.em_andamento', 1)
                ->where('indicadores.checklists.recentes.0.id', $checklistProprio->id)
            );
    }

    public function test_dashboard_omite_indicadores_de_modulos_sem_permissao(): void
    {
        $usuario = User::factory()->create([
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'acessos' => ['checklists'],
        ]);
        $usuario->assignRole('usuario');

        $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('indicadores.chamados', null)
                ->where('indicadores.checklists.total', 0)
            );
    }

    private function criarChamado(User $user, string $status): Chamado
    {
        return Chamado::create([
            'user_id' => $user->id,
            'area_id' => $this->area->id,
            'unidade_id' => $user->unidade_id ?? $this->unidade->id,
            'setor_id' => $user->setor_id ?? $this->setor->id,
            'titulo' => 'Chamado '.$status,
            'descricao' => 'Descrição do chamado.',
            'prioridade' => 'media',
            'status' => $status,
        ]);
    }

    private function criarChecklist(User $user, string $status, ?string $dataFim = null): Checklist
    {
        return Checklist::create([
            'user_id' => $user->id,
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $user->unidade_id ?? $this->unidade->id,
            'setor_id' => $user->setor_id ?? $this->setor->id,
            'titulo' => 'Checklist '.$status,
            'status' => $status,
            'data_fim' => $dataFim,
        ]);
    }
}
