<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona os módulos permitidos por usuário.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('modulos')->nullable()->after('setor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('modulos');
        });
    }
};
