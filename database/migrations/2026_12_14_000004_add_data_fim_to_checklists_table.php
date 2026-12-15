<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona o campo opcional data_fim na tabela checklists.
     */
    public function up(): void
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->date('data_fim')->nullable()->after('status');
        });
    }

    /**
     * Remove o campo data_fim da tabela checklists.
     */
    public function down(): void
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->dropColumn('data_fim');
        });
    }
};
