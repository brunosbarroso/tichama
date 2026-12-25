<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permite textos mais longos nas descrições dos históricos (interações).
     */
    public function up(): void
    {
        Schema::table('chamado_historicos', function (Blueprint $table) {
            $table->text('descricao')->change();
        });
    }

    public function down(): void
    {
        Schema::table('chamado_historicos', function (Blueprint $table) {
            $table->string('descricao', 255)->change();
        });
    }
};
