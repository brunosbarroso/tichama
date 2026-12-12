<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Propriedade do ativo (próprio/alugado) e data da garantia.
     */
    public function up(): void
    {
        Schema::table('ativos', function (Blueprint $table) {
            $table->string('propriedade')->default('proprio')->after('descricao');
            $table->date('data_garantia')->nullable()->after('propriedade');
        });
    }

    public function down(): void
    {
        Schema::table('ativos', function (Blueprint $table) {
            $table->dropColumn(['propriedade', 'data_garantia']);
        });
    }
};
