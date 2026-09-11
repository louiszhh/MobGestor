<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Variacoes de grafia que ja podem ter sido gravadas enquanto a unidade era
    // texto livre. Sem esse mapa, um material antigo ficaria travado numa
    // unidade que o select novo nao oferece e nao passaria mais na validacao.
    private const EQUIVALENCIAS = [
        'm' => 'm',
        'mt' => 'm',
        'mts' => 'm',
        'metro' => 'm',
        'metros' => 'm',
        'un' => 'un',
        'und' => 'un',
        'unid' => 'un',
        'unidade' => 'un',
        'unidades' => 'un',
        'pc' => 'un',
        'peca' => 'un',
        'par' => 'par',
        'pr' => 'par',
        'pares' => 'par',
    ];

    public function up(): void
    {
        $unidadesGravadas = DB::table('materiais')->distinct()->pluck('unidade');

        foreach ($unidadesGravadas as $gravada) {
            $normalizada = self::EQUIVALENCIAS[mb_strtolower(trim((string) $gravada))] ?? 'un';

            if ($normalizada === $gravada) {
                continue;
            }

            DB::table('materiais')->where('unidade', $gravada)->update(['unidade' => $normalizada]);
        }
    }

    public function down(): void
    {
        // Normalizacao de dados: nao ha grafia original para restaurar.
    }
};
