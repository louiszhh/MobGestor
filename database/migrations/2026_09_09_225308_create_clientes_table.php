<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cadastro de clientes (RF18). O campo 'tipo' separa residencial de
        // comercial e alimenta os indicadores da listagem.
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('telefone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('tipo', 20)->default('residencial');
            $table->string('cidade')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
