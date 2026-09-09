<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checklist digital de produção por projeto (RF30). Cada item pode estar
        // ligado a um ambiente e/ou material, ou ser só uma etapa sem material
        // (ex. "montagem dos módulos"). quantidade_concluida permite marcação
        // parcial ou total (RF31); ao aumentar num item com material, dá baixa
        // de estoque (RF32). responsavel_id + confirmado_em registram quem
        // confirmou e quando (RF33).
        Schema::create('checklist_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('ambiente_id')->nullable()->constrained('ambientes')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materiais')->nullOnDelete();
            $table->string('descricao');
            $table->decimal('quantidade_total', 12, 3)->nullable();
            $table->decimal('quantidade_concluida', 12, 3)->default(0);
            $table->string('status', 20)->default('pendente');
            $table->foreignId('responsavel_id')->nullable()->constrained('funcionarios')->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_itens');
    }
};
