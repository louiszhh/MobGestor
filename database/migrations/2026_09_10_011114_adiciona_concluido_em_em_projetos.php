<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data de conclusão do projeto, preenchida automaticamente quando o
        // status vira 'concluido' e limpa se o status voltar para outro valor.
        // Usada para agrupar o faturamento por mês no dashboard (RF43).
        Schema::table('projetos', function (Blueprint $table) {
            $table->timestamp('concluido_em')->nullable()->after('valor_orcamento');
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('concluido_em');
        });
    }
};
