<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Substitui a permissão de módulo pelo catálogo de acessos por item.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('acessos')->nullable()->after('setor_id');
        });

        $itensPorModulo = $this->itensPorModulo();

        DB::table('users')
            ->select('id', 'modulos')
            ->whereNotNull('modulos')
            ->orderBy('id')
            ->get()
            ->each(function (object $user) use ($itensPorModulo): void {
                $modulos = json_decode((string) $user->modulos, true);

                if (! is_array($modulos)) {
                    return;
                }

                $itens = [];

                foreach ($modulos as $modulo) {
                    foreach ($itensPorModulo[$modulo] ?? [] as $item) {
                        $itens[$item] = true;
                    }
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'acessos' => $itens === []
                            ? null
                            : json_encode(array_keys($itens)),
                    ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('modulos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('modulos')->nullable()->after('setor_id');
        });

        $moduloPorItem = $this->moduloPorItem();

        DB::table('users')
            ->select('id', 'acessos')
            ->whereNotNull('acessos')
            ->orderBy('id')
            ->get()
            ->each(function (object $user) use ($moduloPorItem): void {
                $acessos = json_decode((string) $user->acessos, true);

                if (! is_array($acessos)) {
                    return;
                }

                $modulos = [];

                foreach ($acessos as $item) {
                    if (isset($moduloPorItem[$item])) {
                        $modulos[$moduloPorItem[$item]] = true;
                    }
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'modulos' => $modulos === []
                            ? null
                            : json_encode(array_keys($modulos)),
                    ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('acessos');
        });
    }

    /**
     * Itens de acesso de cada módulo na época desta migration.
     *
     * Mapa fixo para que a migration continue previsível mesmo se o catálogo
     * de acessos mudar no futuro.
     *
     * @return array<string, array<int, string>>
     */
    private function itensPorModulo(): array
    {
        return [
            'chamados' => ['chamados', 'atendimentos', 'ativos', 'materiais', 'definicoes'],
            'checklist' => ['checklists'],
        ];
    }

    /**
     * Módulo ao qual cada item pertence na época desta migration.
     *
     * @return array<string, string>
     */
    private function moduloPorItem(): array
    {
        return [
            'chamados' => 'chamados',
            'atendimentos' => 'chamados',
            'ativos' => 'chamados',
            'materiais' => 'chamados',
            'definicoes' => 'chamados',
            'checklists' => 'checklist',
        ];
    }
};
