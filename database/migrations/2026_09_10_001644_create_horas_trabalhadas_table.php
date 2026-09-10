<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Horas normais trabalhadas por funcionário em cada projeto (RF34), base
        // do custo de mão de obra do orçamento (RF35). Não confundir com
        // horas_extras, que é controle mensal de folha, sem projeto.
        Schema::create('horas_trabalhadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->date('data');
            $table->decimal('quantidade_horas', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horas_trabalhadas');
    }
};
