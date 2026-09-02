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

    public function scopeChave($query, string $chave)
    {
        return $query->where('chave', $chave);
    }

    public static function valor(string $chave, ?string $padrao = null): ?string
    {
        return static::query()->where('chave', $chave)->value('valor') ?? $padrao;
    }

    public static function definir(string $chave, string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }

    // Valor da hora usado no calculo de mao de obra (RF27, RF35).
    public static function valorHora(): float
    {
        return (float) static::valor('valor_hora', '50');
    }
}
