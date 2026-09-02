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
        // Codigo de barras/QR (RF13). Nem todo material precisa ter um
        // cadastrado, mas se tiver, nao pode repetir.
        Schema::table('materiais', function (Blueprint $table) {
            $table->string('codigo')->nullable()->unique()->after('especificacao');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materiais', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
