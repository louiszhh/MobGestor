<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Impede duas linhas com o mesmo nome e especificacao (RF01-10: cadastro
        // duplicado deve usar "Entrada de material", nao criar outra linha).
        // Obs: no Postgres, NULL nao e considerado igual a NULL, entao duas linhas
        // com o mesmo nome e especificacao vazia ainda passariam por este indice;
        // a validacao da aplicacao (MaterialController) cobre esse caso.
        Schema::table('materiais', function (Blueprint $table) {
            $table->unique(['nome', 'especificacao'], 'materiais_nome_especificacao_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materiais', function (Blueprint $table) {
            $table->dropUnique('materiais_nome_especificacao_unique');
        });
    }
};
