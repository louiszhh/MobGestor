<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Projetos vinculados a um cliente (RF19). O campo 'tipo_imovel' cobre o
        // RF21 e 'status' acompanha o ciclo de vida do projeto (orçamento ->
        // produção -> montagem -> concluído), usado em telas de acompanhamento.
        Schema::create('projetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('nome');
            $table->string('tipo_imovel');
            $table->string('status')->default('orcamento');
            $table->date('data_inicio')->nullable();
            $table->date('previsao_entrega')->nullable();
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projetos');
    }
};
