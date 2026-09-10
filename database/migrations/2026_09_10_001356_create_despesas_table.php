<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Despesas adicionais de um projeto (RF36): frete, combustível, outros.
        // As despesas de tipo 'frete' também compõem o custo de deslocamento
        // (RF37), calculado ao vivo, sem coluna própria.
        Schema::create('despesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('tipo');
            $table->string('descricao')->nullable();
            $table->decimal('valor', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despesas');
    }
};
