<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quantidade do material que ja esta reservada para projetos (RF24).
        // O disponivel real e estoque_atual - quantidade_reservada.
        Schema::table('materiais', function (Blueprint $table) {
            $table->decimal('quantidade_reservada', 12, 3)->default(0)->after('estoque_minimo');
        });
    }

    public function down(): void
    {
        Schema::table('materiais', function (Blueprint $table) {
            $table->dropColumn('quantidade_reservada');
        });
    }
};
