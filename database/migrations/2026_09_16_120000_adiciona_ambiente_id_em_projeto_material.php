<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projeto_material', function (Blueprint $table) {
            // O mesmo material pode ser vinculado a mais de um ambiente do
            // mesmo projeto, com quantidade diferente em cada um, entao o par
            // (projeto, material) deixa de ser unico.
            $table->dropUnique(['projeto_id', 'material_id']);

            // Nulo quando o material e do projeto como um todo e nao de um
            // comodo especifico (ex.: cola, parafuso). Se o ambiente for
            // excluido, o vinculo continua valendo como material geral.
            $table->foreignId('ambiente_id')
                ->nullable()
                ->after('material_id')
                ->constrained('ambientes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projeto_material', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ambiente_id');
            $table->unique(['projeto_id', 'material_id']);
        });
    }
};
