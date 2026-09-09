<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registro de horas extras mensais por funcionário (RF26). valor_calculado
        // é gravado na criação (horas x valor da hora configurado, RF27) e não é
        // editável direto; reflete o valor da hora vigente no momento do registro.
        Schema::create('horas_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('funcionario_id')->constrained('funcionarios')->cascadeOnDelete();
            $table->date('data');
            $table->decimal('quantidade_horas', 8, 2);
            $table->decimal('valor_calculado', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horas_extras');
    }
};
