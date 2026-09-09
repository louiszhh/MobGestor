<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vínculo de materiais a um projeto (RF22) com a quantidade prevista.
        // quantidade_reservada guarda quanto foi reservado logicamente para este
        // vínculo (RF24). A reserva não altera o estoque físico do material,
        // que só muda por entrada ou saída real (RF11/RF12).
        Schema::create('projeto_material', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materiais')->cascadeOnDelete();
            $table->decimal('quantidade_prevista', 12, 3)->default(0);
            $table->decimal('quantidade_reservada', 12, 3)->default(0);
            $table->timestamps();

            $table->unique(['projeto_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projeto_material');
    }
};
