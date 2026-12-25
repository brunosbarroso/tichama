<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
<<<<<<< HEAD
     * Áreas atribuídas a cada supervisor.
=======
     * Áreas de chamados sob supervisão de cada usuário.
>>>>>>> 615a019 (Melhorias)
     */
    public function up(): void
    {
        Schema::create('area_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_user');
    }
};
