<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configuracoes simples em pares chave/valor. Por enquanto guarda apenas
        // o valor da hora usado no calculo de mao de obra (RF27, RF35).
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
