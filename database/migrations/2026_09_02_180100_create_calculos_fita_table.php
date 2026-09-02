<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Calculo de metragem de fita de borda (RF38, RF39). Guarda as dimensoes
        // da peca, quantas pecas e quantos lados recebem fita, e a metragem
        // resultante. Formula simplificada (ver CalculoFita::calcularMetragem).
        Schema::create('calculos_fita', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('descricao')->nullable();
            $table->integer('comprimento_mm');
            $table->integer('largura_mm');
            $table->integer('quantidade_pecas')->default(1);
            $table->unsignedTinyInteger('lados_com_fita')->default(4);
            $table->decimal('metragem_calculada', 12, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculos_fita');
    }
};
