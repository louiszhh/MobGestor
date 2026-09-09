<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $fillable = [
        'chave',
        'valor',
    ];

    // Valor da hora usado no cálculo de horas extras (RF27). Se a chave não
    // existir, cai no padrão.
    public const VALOR_HORA_PADRAO = '50.00';

    public static function valor(string $chave, ?string $padrao = null): ?string
    {
        return static::query()->where('chave', $chave)->value('valor') ?? $padrao;
    }

    public static function definir(string $chave, string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }

    public static function valorHora(): float
    {
        return (float) static::valor('valor_hora', self::VALOR_HORA_PADRAO);
    }
}
