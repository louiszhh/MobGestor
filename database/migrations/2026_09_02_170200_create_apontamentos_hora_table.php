<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Apontamento de horas: horas extras avulsas (RF26) e horas trabalhadas
        // em um projeto (RF34). O tipo separa os dois casos. O valor e calculado
        // na hora da exibicao (horas x valor_hora configurado), nao e gravado.
        Schema::create('apontamentos_hora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->cascadeOnDelete();
            $table->foreignId('projeto_id')->nullable()->constrained('projetos')->nullOnDelete();
            $table->date('data');
            $table->decimal('quantidade_horas', 8, 2);
            $table->string('tipo', 20)->default('projeto');
            $table->string('observacao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apontamentos_hora');
    }
};
