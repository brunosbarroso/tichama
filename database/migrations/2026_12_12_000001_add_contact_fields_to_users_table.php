<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('celular', 20)->nullable()->after('email');

            $table->foreignId('unidade_id')
                ->nullable()
                ->after('area_id')
                ->constrained('unidades')
                ->nullOnDelete();

            $table->foreignId('setor_id')
                ->nullable()
                ->after('unidade_id')
                ->constrained('setores')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('setor_id');
            $table->dropConstrainedForeignId('unidade_id');
            $table->dropColumn('celular');
            $table->string('email')->nullable(false)->change();
        });
    }
};
