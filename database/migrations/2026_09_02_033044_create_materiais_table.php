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
        // Tabela unica de materiais (RF01 a RF10). A coluna 'categoria' separa
        // os oito tipos: Chapas, Ferragens, Parafusos, Fita de Borda,
        // Acabamentos, Puxadores, LEDs e Perfis para Portas.
        Schema::create('materiais', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('categoria');
            $table->string('especificacao')->nullable();
            $table->string('unidade', 20);
            $table->decimal('estoque_atual', 12, 3)->default(0);
            $table->decimal('estoque_minimo', 12, 3)->default(0);
            $table->decimal('custo_unitario', 12, 2)->default(0);
            $table->string('localizacao')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materiais');
    }
};
