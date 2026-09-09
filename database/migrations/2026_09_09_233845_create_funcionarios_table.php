<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cadastro de funcionários (RF25). A foto é opcional e por enquanto
        // entra como URL; o upload de arquivo fica para depois da entrega.
        // user_id é opcional: nem todo funcionário tem login no sistema. Quando
        // existe, é esse vínculo que habilita o funcionário a ver seus projetos
        // e materiais (RF28, RF29).
        Schema::create('funcionarios', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('funcao');
            $table->string('foto_url')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funcionarios');
    }
};
