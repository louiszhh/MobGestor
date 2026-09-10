<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Valor do orçamento aprovado pelo cliente para o projeto. Usado no
        // resumo do orçamento (RF40) para calcular o saldo disponível. Nullable
        // porque nem todo projeto tem um orçamento aprovado ainda.
        Schema::table('projetos', function (Blueprint $table) {
            $table->decimal('valor_orcamento', 12, 2)->nullable()->after('descricao');
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('valor_orcamento');
        });
    }
};
