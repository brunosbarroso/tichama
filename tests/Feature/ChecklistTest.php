<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Setor;
use App\Models\Unidade;
use App\Models\User;
use App\Modules\Chamados\Models\Chamado;
use App\Modules\Checklist\Models\Checklist;
use App\Modules\Checklist\Models\ChecklistAnexo;
use App\Modules\Checklist\Models\TipoChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected User $tecnico;

    protected Area $area;

    protected TipoChecklist $tipoChecklist;

    protected Unidade $unidade;

    protected Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->area = Area::create(['nome' => 'TI', 'slug' => 'ti']);
        $this->tipoChecklist = TipoChecklist::create(['nome' => 'Inspeção preventiva']);
        $this->unidade = Unidade::create(['nome' => 'HFM']);
        $this->setor = $this->unidade->setores()->create(['nome' => 'Pronto Socorro']);
        $this->tecnico = $this->criarUsuarioComPapel('tecnico');
    }

    public function test_guests_are_redirected_from_checklists(): void
    {
        $this->get(route('checklists.index'))->assertRedirect(route('login'));
        $this->get(route('checklists.create'))->assertRedirect(route('login'));
    }

    public function test_usuario_role_cannot_access_checklists(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('checklists.index'))
            ->assertForbidden();
    }

    public function test_tecnico_can_create_a_checklist_with_items(): void
    {
        $response = $this->actingAs($this->tecnico)->post(route('checklists.store'), [
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção preventiva do ar-condicionado',
            'descricao' => 'Verificar o equipamento do corredor.',
            'data_fim' => '2026-12-20',
            'itens' => ['Conferir filtro', 'Medir temperatura'],
        ]);

        $checklist = Checklist::firstOrFail();

        $response->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('checklists', [
            'id' => $checklist->id,
            'user_id' => $this->tecnico->id,
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção preventiva do ar-condicionado',
            'status' => 'aberto',
        ]);
        $this->assertSame('2026-12-20', $checklist->data_fim?->format('Y-m-d'));

        $this->assertSame(
            ['Conferir filtro', 'Medir temperatura'],
            $checklist->itens()->pluck('descricao')->all(),
        );
    }

    public function test_checklist_requires_tipo_checklist(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('checklists.store'), [
                'area_id' => $this->area->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Checklist sem tipo',
                'itens' => ['Item 1'],
            ])
            ->assertSessionHasErrors('tipo_checklist_id');

        $this->assertDatabaseCount('checklists', 0);
    }

    public function test_checklist_requires_at_least_one_item(): void
    {
        $this->actingAs($this->tecnico)
            ->post(route('checklists.store'), [
                'area_id' => $this->area->id,
                'tipo_checklist_id' => $this->tipoChecklist->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Checklist sem itens',
                'itens' => [],
            ])
            ->assertSessionHasErrors('itens');

        $this->assertDatabaseCount('checklists', 0);
    }

    public function test_tecnico_can_add_toggle_and_remove_items(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);

        $this->actingAs($this->tecnico)
            ->post(route('checklists.itens.store', $checklist), [
                'descricao' => 'Medir temperatura',
            ])
            ->assertRedirect();

        $item = $checklist->itens()->where('descricao', 'Medir temperatura')->firstOrFail();

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'concluido' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue($item->fresh()->concluido);
        $this->assertSame(50, $checklist->fresh()->progresso());

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.itens.destroy', [$checklist, $item]))
            ->assertRedirect();

        $this->assertDatabaseMissing('checklist_itens', ['id' => $item->id]);
    }

    public function test_tecnico_can_set_item_alerta_em_execucao_and_observacao(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'em_execucao',
                'observacao' => 'Aguardando chegada do filtro novo.',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('em_execucao', $item->status);
        $this->assertFalse($item->concluido);
        $this->assertSame('Aguardando chegada do filtro novo.', $item->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'alerta',
                'observacao' => 'Equipamento apresentando ruído forte.',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('alerta', $item->status);
        $this->assertFalse($item->concluido);
        $this->assertSame('Equipamento apresentando ruído forte.', $item->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'concluido',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('concluido', $item->status);
        $this->assertTrue($item->concluido);
        $this->assertSame(100, $checklist->fresh()->progresso());

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'observacao' => '   ',
            ])
            ->assertRedirect();

        $this->assertNull($item->fresh()->observacao);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), [
                'status' => 'invalido',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_checklist_status_syncs_automatically_when_items_change(): void
    {
        $checklist = $this->criarChecklist(['Item 1', 'Item 2']);
        [$item1, $item2] = $checklist->itens()->get()->all();

        $this->assertSame('aberto', $checklist->fresh()->status);

        // Marcar item como alerta coloca o checklist em andamento.
        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item1]), [
                'status' => 'alerta',
            ])
            ->assertRedirect();

        $this->assertSame('em_andamento', $checklist->fresh()->status);

        // Reabrir o único item marcado volta para aberto.
        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item1]), [
                'status' => 'pendente',
            ])
            ->assertRedirect();

        $this->assertSame('aberto', $checklist->fresh()->status);

        // Marcar item como em execução coloca o checklist em andamento.
        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item1]), [
                'status' => 'em_execucao',
            ])
            ->assertRedirect();

        $this->assertSame('em_andamento', $checklist->fresh()->status);

        // Concluir apenas um dos dois itens mantém em andamento.
        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item1]), [
                'status' => 'concluido',
            ])
            ->assertRedirect();

        $this->assertSame('em_andamento', $checklist->fresh()->status);

        // Concluir todos os itens altera o checklist para concluído.
        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item2]), [
                'status' => 'concluido',
            ])
            ->assertRedirect();

        $this->assertSame('concluido', $checklist->fresh()->status);

        // Adicionar novo item pendente reabre para em andamento.
        $this->actingAs($this->tecnico)
            ->post(route('checklists.itens.store', $checklist), [
                'descricao' => 'Item 3',
            ])
            ->assertRedirect();

        $this->assertSame('em_andamento', $checklist->fresh()->status);

        // Remover o único item pendente volta para concluído (todos os restantes concluídos).
        $item3 = $checklist->itens()->where('descricao', 'Item 3')->firstOrFail();

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.itens.destroy', [$checklist, $item3]))
            ->assertRedirect();

        $this->assertSame('concluido', $checklist->fresh()->status);
    }

    public function test_tecnico_can_upload_view_and_remove_anexos_for_checklist_and_item(): void
    {
        Storage::fake('local');

        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();

        $fotoChecklist = UploadedFile::fake()->image('fachada.jpg', 600, 400);
        $pdfChecklist = UploadedFile::fake()->create('laudo.pdf', 120, 'application/pdf');

        $this->actingAs($this->tecnico)
            ->post(route('checklists.anexos.store', $checklist), [
                'arquivos' => [$fotoChecklist, $pdfChecklist],
            ])
            ->assertRedirect();

        $this->assertSame(2, $checklist->anexosGerais()->count());

        $fotoItem = UploadedFile::fake()->image('filtro-sujo.png', 400, 400);

        $this->actingAs($this->tecnico)
            ->post(route('checklists.itens.anexos.store', [$checklist, $item]), [
                'arquivos' => [$fotoItem],
            ])
            ->assertRedirect();

        $this->assertSame(1, $item->anexos()->count());

        /** @var ChecklistAnexo $anexoGeral */
        $anexoGeral = $checklist->anexosGerais()->where('nome_original', 'fachada.jpg')->firstOrFail();
        /** @var ChecklistAnexo $anexoItem */
        $anexoItem = $item->anexos()->firstOrFail();

        Storage::disk('local')->assertExists($anexoGeral->caminho);
        Storage::disk('local')->assertExists($anexoItem->caminho);
        $this->assertTrue($anexoGeral->eh_imagem);
        $this->assertTrue($anexoItem->eh_imagem);

        $this->actingAs($this->tecnico)
            ->get(route('checklists.show', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Show')
                ->has('checklist.anexos_gerais', 2)
                ->has('checklist.itens.0.anexos', 1)
                ->where('checklist.itens.0.anexos.0.nome_original', 'filtro-sujo.png')
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.anexos.show', [$checklist, $anexoGeral]))
            ->assertOk();

        $this->actingAs($this->tecnico)
            ->get(route('checklists.anexos.show', [$checklist, $anexoGeral, 'download' => 1]))
            ->assertOk()
            ->assertDownload('fachada.jpg');

        $usuario = $this->criarUsuarioComPapel('usuario');

        $this->actingAs($usuario)
            ->get(route('checklists.anexos.show', [$checklist, $anexoGeral]))
            ->assertForbidden();

        $arquivoInvalido = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

        $this->actingAs($this->tecnico)
            ->post(route('checklists.anexos.store', $checklist), [
                'arquivos' => [$arquivoInvalido],
            ])
            ->assertSessionHasErrors('arquivos.0');

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.anexos.destroy', [$checklist, $anexoItem]))
            ->assertRedirect();

        $this->assertDatabaseMissing('checklist_anexos', ['id' => $anexoItem->id]);
        Storage::disk('local')->assertMissing($anexoItem->caminho);
    }

    public function test_checklist_can_generate_a_chamado_and_keep_the_link(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro', 'Medir temperatura']);

        $response = $this->actingAs($this->tecnico)
            ->post(route('checklists.gerar-chamado', $checklist));

        $chamado = Chamado::firstOrFail();

        $response->assertRedirect(route('chamados.show', $chamado));

        $this->assertDatabaseHas('chamado_checklist', [
            'chamado_id' => $chamado->id,
            'checklist_id' => $checklist->id,
        ]);

        $this->assertStringContainsString('Conferir filtro', $chamado->descricao);
        $this->assertStringContainsString('Medir temperatura', $chamado->descricao);

        $this->assertDatabaseHas('chamado_historicos', [
            'chamado_id' => $chamado->id,
            'user_id' => $this->tecnico->id,
            'tipo' => 'abertura',
        ]);
    }

    public function test_chamado_can_generate_a_checklist_and_keep_the_link(): void
    {
        $chamado = $this->criarChamado();

        $response = $this->actingAs($this->tecnico)
            ->post(route('checklists.de-chamado', $chamado));

        $checklist = Checklist::firstOrFail();

        $response->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('chamado_checklist', [
            'chamado_id' => $chamado->id,
            'checklist_id' => $checklist->id,
        ]);

        $this->assertSame($chamado->unidade_id, $checklist->unidade_id);
        $this->assertSame($chamado->setor_id, $checklist->setor_id);
        $this->assertDatabaseHas('checklist_itens', ['checklist_id' => $checklist->id]);
    }

    public function test_usuario_role_cannot_generate_checklist_from_chamado(): void
    {
        $usuario = $this->criarUsuarioComPapel('usuario');
        $chamado = $this->criarChamado();

        $this->actingAs($usuario)
            ->post(route('checklists.de-chamado', $chamado))
            ->assertForbidden();
    }

    public function test_checklist_can_be_updated_and_removed(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $outroTipo = TipoChecklist::create(['nome' => 'Rotina diária']);

        $this->actingAs($this->tecnico)
            ->put(route('checklists.update', $checklist), [
                'area_id' => $this->area->id,
                'tipo_checklist_id' => $outroTipo->id,
                'unidade_id' => $this->unidade->id,
                'setor_id' => $this->setor->id,
                'titulo' => 'Inspeção concluída',
                'descricao' => 'Checklist finalizado.',
                'status' => 'concluido',
                'data_fim' => '2026-12-25',
            ])
            ->assertRedirect(route('checklists.show', $checklist));

        $this->assertDatabaseHas('checklists', [
            'id' => $checklist->id,
            'tipo_checklist_id' => $outroTipo->id,
            'titulo' => 'Inspeção concluída',
            'status' => 'concluido',
        ]);
        $this->assertSame('2026-12-25', $checklist->fresh()->data_fim?->format('Y-m-d'));

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.destroy', $checklist))
            ->assertRedirect(route('checklists.index'));

        $this->assertDatabaseMissing('checklists', ['id' => $checklist->id]);
        $this->assertDatabaseMissing('checklist_itens', ['checklist_id' => $checklist->id]);
    }

    public function test_checklist_can_be_copied_without_anexos_or_item_statuses(): void
    {
        Storage::fake('local');

        $checklist = $this->criarChecklist(['Conferir filtro', 'Medir temperatura']);
        $checklist->update(['status' => 'concluido']);

        [$item1, $item2] = $checklist->itens()->get()->all();
        $item1->update(['status' => 'concluido', 'concluido' => true, 'observacao' => 'OK']);
        $item2->update(['status' => 'alerta', 'concluido' => false, 'observacao' => 'Verificar']);

        $this->actingAs($this->tecnico)->post(route('checklists.anexos.store', $checklist), [
            'arquivos' => [UploadedFile::fake()->image('geral.jpg')],
        ]);
        $this->actingAs($this->tecnico)->post(route('checklists.itens.anexos.store', [$checklist, $item1]), [
            'arquivos' => [UploadedFile::fake()->image('item.jpg')],
        ]);

        $chamado = $this->criarChamado();
        $checklist->chamados()->attach($chamado);

        $response = $this->actingAs($this->tecnico)
            ->post(route('checklists.copiar', $checklist));

        $copia = Checklist::where('id', '!=', $checklist->id)->firstOrFail();

        $response->assertRedirect(route('checklists.show', $copia));

        $this->assertSame($checklist->area_id, $copia->area_id);
        $this->assertSame($checklist->tipo_checklist_id, $copia->tipo_checklist_id);
        $this->assertSame($checklist->unidade_id, $copia->unidade_id);
        $this->assertSame($checklist->setor_id, $copia->setor_id);
        $this->assertSame($checklist->titulo, $copia->titulo);
        $this->assertSame($checklist->descricao, $copia->descricao);
        $this->assertSame('aberto', $copia->status);

        $itensCopia = $copia->itens()->get();
        $this->assertSame(['Conferir filtro', 'Medir temperatura'], $itensCopia->pluck('descricao')->all());
        $this->assertSame(['pendente', 'pendente'], $itensCopia->pluck('status')->all());
        $this->assertSame([false, false], $itensCopia->pluck('concluido')->all());
        $this->assertSame([null, null], $itensCopia->pluck('observacao')->all());

        $this->assertSame(0, $copia->anexos()->count());
        $this->assertSame(0, $copia->chamados()->count());
    }

    public function test_checklist_pages_render(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $chamado = $this->criarChamado();
        $checklist->chamados()->attach($chamado);

        $this->actingAs($this->tecnico)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Index')
                ->where('checklists.data.0.titulo', 'Inspeção de rotina')
                ->where('checklists.data.0.tipo_checklist.nome', 'Inspeção preventiva')
                ->where('checklists.data.0.itens_alerta_count', 0)
                ->has('unidades', 1)
                ->has('tipos', 1)
                ->where('filtros.q', '')
                ->where('filtros.unidade', null)
                ->where('filtros.tipo', null)
                ->where('filtros.status', '')
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Create')
                ->has('areas', 1)
                ->has('tipos', 1)
                ->has('unidades', 1)
                ->has('setores', 0)
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.show', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Show')
                ->where('checklist.id', $checklist->id)
                ->where('checklist.tipo_checklist.nome', 'Inspeção preventiva')
                ->where('checklist.itens.0.descricao', 'Conferir filtro')
                ->where('checklist.chamados.0.titulo', 'Ar-condicionado com falha')
                ->has('chamadosDisponiveis', 0)
            );

        $this->actingAs($this->tecnico)
            ->get(route('checklists.edit', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checklists/Edit')
                ->where('checklist.id', $checklist->id)
                ->where('checklist.tipo_checklist_id', $this->tipoChecklist->id)
                ->has('areas', 1)
                ->has('tipos', 1)
                ->has('unidades', 1)
                ->has('setores', 1)
            );

        $this->actingAs($this->tecnico)
            ->get(route('chamados.show', $chamado))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Chamados/Show')
                ->where('chamado.checklists.0.titulo', 'Inspeção de rotina')
            );

        $this->actingAs($this->tecnico)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.acessos', fn ($acessos) => collect($acessos)->contains('checklists'))
            );
    }

    public function test_usuario_restrito_de_outra_unidade_nao_visualiza_nem_gerencia_checklist(): void
    {
        Storage::fake('local');

        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();

        $outraUnidade = Unidade::create(['nome' => 'HFA']);
        $outroSetor = $outraUnidade->setores()->create(['nome' => 'Recepção']);

        Role::findOrCreate('usuario', 'web');
        $outroUsuario = User::factory()->create([
            'unidade_id' => $outraUnidade->id,
            'setor_id' => $outroSetor->id,
            'acessos' => ['checklists', 'chamados'],
        ]);
        $outroUsuario->assignRole('usuario');

        $dadosUpdate = [
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Tentativa de alteração',
        ];

        $this->actingAs($outroUsuario)->get(route('checklists.show', $checklist))->assertForbidden();
        $this->actingAs($outroUsuario)->get(route('checklists.edit', $checklist))->assertForbidden();
        $this->actingAs($outroUsuario)->put(route('checklists.update', $checklist), $dadosUpdate)->assertForbidden();
        $this->actingAs($outroUsuario)->delete(route('checklists.destroy', $checklist))->assertForbidden();
        $this->actingAs($outroUsuario)->post(route('checklists.copiar', $checklist))->assertForbidden();
        $this->actingAs($outroUsuario)->post(route('checklists.gerar-chamado', $checklist))->assertForbidden();
        $this->actingAs($outroUsuario)->post(route('checklists.itens.store', $checklist), ['descricao' => 'Novo'])->assertForbidden();
        $this->actingAs($outroUsuario)->patch(route('checklists.itens.update', [$checklist, $item]), ['descricao' => 'Alterado'])->assertForbidden();
        $this->actingAs($outroUsuario)->delete(route('checklists.itens.destroy', [$checklist, $item]))->assertForbidden();
        $this->actingAs($outroUsuario)->post(route('checklists.anexos.store', $checklist), [
            'arquivos' => [UploadedFile::fake()->image('anexo.jpg')],
        ])->assertForbidden();
        $this->actingAs($outroUsuario)->post(route('checklists.itens.anexos.store', [$checklist, $item]), [
            'arquivos' => [UploadedFile::fake()->image('anexo.jpg')],
        ])->assertForbidden();

        $this->actingAs($outroUsuario)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('checklists.data', 0));
    }

    public function test_usuario_restrito_da_mesma_unidade_visualiza_mas_nao_gerencia_checklist(): void
    {
        Storage::fake('local');

        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();

        Role::findOrCreate('usuario', 'web');
        $mesmaUnidade = User::factory()->create([
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'acessos' => ['checklists', 'chamados'],
        ]);
        $mesmaUnidade->assignRole('usuario');

        /** @var ChecklistAnexo $anexo */
        $anexo = $checklist->anexos()->create([
            'checklist_item_id' => null,
            'user_id' => $this->tecnico->id,
            'nome_original' => 'foto.jpg',
            'caminho' => "checklists/{$checklist->id}/foto.jpg",
            'mime_type' => 'image/jpeg',
            'tamanho' => 100,
        ]);
        Storage::disk('local')->put($anexo->caminho, 'conteudo');

        $this->actingAs($mesmaUnidade)
            ->get(route('checklists.show', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Checklists/Show'));

        $this->actingAs($mesmaUnidade)->get(route('checklists.anexos.show', [$checklist, $anexo]))->assertOk();

        $this->actingAs($mesmaUnidade)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('checklists.data', 1));

        $this->actingAs($mesmaUnidade)->get(route('checklists.edit', $checklist))->assertForbidden();
        $this->actingAs($mesmaUnidade)->put(route('checklists.update', $checklist), [
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Tentativa',
        ])->assertForbidden();
        $this->actingAs($mesmaUnidade)->delete(route('checklists.destroy', $checklist))->assertForbidden();
        $this->actingAs($mesmaUnidade)->post(route('checklists.gerar-chamado', $checklist))->assertForbidden();
        $this->actingAs($mesmaUnidade)->patch(route('checklists.itens.update', [$checklist, $item]), ['concluido' => 1])->assertForbidden();
        $this->actingAs($mesmaUnidade)->delete(route('checklists.itens.destroy', [$checklist, $item]))->assertForbidden();
        $this->actingAs($mesmaUnidade)->delete(route('checklists.anexos.destroy', [$checklist, $anexo]))->assertForbidden();
        $this->actingAs($mesmaUnidade)->post(route('checklists.itens.anexos.store', [$checklist, $item]), [
            'arquivos' => [UploadedFile::fake()->image('anexo.jpg')],
        ])->assertForbidden();

        $this->assertDatabaseHas('checklist_itens', ['id' => $item->id, 'concluido' => false]);
        $this->assertDatabaseHas('checklist_anexos', ['id' => $anexo->id]);
    }

    public function test_chamados_disponiveis_respeitam_visao_restrita_do_dono_do_checklist(): void
    {
        Role::findOrCreate('usuario', 'web');
        $dono = User::factory()->create([
            'unidade_id' => null,
            'setor_id' => null,
            'acessos' => ['checklists', 'chamados'],
        ]);
        $dono->assignRole('usuario');

        $checklist = $dono->checklists()->create([
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Checklist próprio',
            'status' => 'aberto',
        ]);
        $checklist->itens()->create(['descricao' => 'Item', 'ordem' => 1]);

        $chamadoProprio = Chamado::create([
            'user_id' => $dono->id,
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Chamado do dono',
            'descricao' => 'Visível ao dono.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        Chamado::create([
            'user_id' => $this->tecnico->id,
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Chamado de terceiro',
            'descricao' => 'Não visível ao usuário restrito.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);

        $this->actingAs($dono)
            ->get(route('checklists.show', $checklist))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('chamadosDisponiveis', 1)
                ->where('chamadosDisponiveis.0.id', $chamadoProprio->id)
            );
    }

    public function test_checklist_cancelado_permanece_cancelado_e_nao_aceita_alteracoes(): void
    {
        Storage::fake('local');

        $checklist = $this->criarChecklist(['Conferir filtro']);
        $item = $checklist->itens()->firstOrFail();
        $checklist->update(['status' => 'cancelado']);

        $item->update(['status' => 'concluido', 'concluido' => true]);
        $checklist->sincronizarStatusPelosItens();

        $this->assertSame('cancelado', $checklist->fresh()->status);

        $this->actingAs($this->tecnico)
            ->patch(route('checklists.itens.update', [$checklist, $item]), ['status' => 'pendente'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->tecnico)
            ->post(route('checklists.itens.store', $checklist), ['descricao' => 'Novo item'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->tecnico)
            ->delete(route('checklists.itens.destroy', [$checklist, $item]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->tecnico)
            ->post(route('checklists.anexos.store', $checklist), [
                'arquivos' => [UploadedFile::fake()->image('anexo.jpg')],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('cancelado', $checklist->fresh()->status);
        $this->assertSame('concluido', $item->fresh()->status);
        $this->assertDatabaseCount('checklist_anexos', 0);
    }

    public function test_nao_permite_alterar_localizacao_de_checklist_com_chamados_vinculados(): void
    {
        $checklist = $this->criarChecklist(['Conferir filtro']);
        $chamado = $this->criarChamado();
        $checklist->chamados()->attach($chamado);

        $outroSetor = $this->unidade->setores()->create(['nome' => 'UTI']);

        $dados = [
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $outroSetor->id,
            'titulo' => 'Inspeção de rotina',
        ];

        $this->actingAs($this->tecnico)
            ->put(route('checklists.update', $checklist), $dados)
            ->assertSessionHasErrors('unidade_id');

        $this->assertSame($this->setor->id, $checklist->fresh()->setor_id);

        $this->actingAs($this->tecnico)
            ->put(route('checklists.update', $checklist), [...$dados, 'setor_id' => $this->setor->id, 'titulo' => 'Título atualizado'])
            ->assertRedirect(route('checklists.show', $checklist));

        $this->assertSame('Título atualizado', $checklist->fresh()->titulo);

        $checklist->chamados()->detach($chamado->id);

        $this->actingAs($this->tecnico)
            ->put(route('checklists.update', $checklist), $dados)
            ->assertRedirect(route('checklists.show', $checklist));

        $this->assertSame($outroSetor->id, $checklist->fresh()->setor_id);
    }

    private function criarChecklist(array $itens = ['Conferir filtro']): Checklist
    {
        $checklist = $this->tecnico->checklists()->create([
            'area_id' => $this->area->id,
            'tipo_checklist_id' => $this->tipoChecklist->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Inspeção de rotina',
            'descricao' => 'Checklist de teste.',
            'status' => 'aberto',
        ]);

        foreach (array_values($itens) as $indice => $descricao) {
            $checklist->itens()->create([
                'descricao' => $descricao,
                'ordem' => $indice + 1,
            ]);
        }

        return $checklist;
    }

    private function criarChamado(): Chamado
    {
        return Chamado::create([
            'user_id' => $this->tecnico->id,
            'area_id' => $this->area->id,
            'unidade_id' => $this->unidade->id,
            'setor_id' => $this->setor->id,
            'titulo' => 'Ar-condicionado com falha',
            'descricao' => 'O equipamento não está gelando.',
            'prioridade' => 'media',
            'status' => 'aberto',
        ]);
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
