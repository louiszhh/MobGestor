<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checklist digital dos materiais/etapas de um projeto (RF30). Permite
        // marcacao parcial (quantidade_concluida) ou total (RF31). Quando um
        // item vinculado a material e concluido, gera baixa de estoque (RF32).
        // confirmado_por + confirmado_em registram quem fechou o item (RF33).
        Schema::create('itens_checklist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('ambiente_id')->nullable()->constrained('ambientes')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materiais')->nullOnDelete();
            $table->string('descricao');
            $table->decimal('quantidade_total', 12, 3)->default(0);
            $table->decimal('quantidade_concluida', 12, 3)->default(0);
            $table->string('status', 20)->default('pendente');
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itens_checklist');
    }
};
