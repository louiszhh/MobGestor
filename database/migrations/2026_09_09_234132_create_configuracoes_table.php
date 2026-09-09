<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configurações gerais em pares chave/valor. Por enquanto guarda só o
        // valor da hora usado no cálculo de horas extras (RF27), que precisa ser
        // ajustável sem mexer no código.
        Schema::create('configuracoes', function (Blueprint $table) {
            $table->id();
            $table->string('chave')->unique();
            $table->string('valor')->nullable();
            $table->timestamps();
        });

        DB::table('configuracoes')->insert([
            'chave' => 'valor_hora',
            'valor' => '50.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
    }
};
