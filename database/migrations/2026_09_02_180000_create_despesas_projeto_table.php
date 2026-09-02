<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Despesas adicionais de um projeto (RF36): frete, combustivel, viagens
        // e outros. A soma de frete + combustivel forma o custo de deslocamento (RF37).
        Schema::create('despesas_projeto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('tipo', 20)->default('outros');
            $table->string('descricao');
            $table->decimal('valor', 12, 2);
            $table->date('data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despesas_projeto');
    }
};
