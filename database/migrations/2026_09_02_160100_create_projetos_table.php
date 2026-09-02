<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Projetos vinculados a um cliente (RF19). O tipo de imovel (RF21) e um
        // texto livre curto (apartamento, casa, comercial, etc.). O status
        // alimenta os indicadores do dashboard (RF42). O valor do orcamento
        // aprovado e usado nos calculos de custo (RF40, RF41) e no faturamento.
        Schema::create('projetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('nome');
            $table->string('tipo_imovel')->nullable();
            $table->date('data_inicio')->nullable();
            $table->date('previsao_entrega')->nullable();
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('orcamento');
            $table->decimal('valor_orcamento', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projetos');
    }
};
