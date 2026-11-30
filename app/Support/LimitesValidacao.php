<?php

namespace App\Support;

// Tetos de validacao compartilhados pelos formularios. Ficam num lugar so para
// o servidor e o HTML (atributos max/maxlength) usarem os mesmos numeros, e
// para baterem com a precisao real das colunas no banco.
final class LimitesValidacao
{
    // Colunas string() sem tamanho explicito viram varchar(255) no Postgres.
    public const TEXTO = 255;

    // Descricao do projeto e coluna text, o teto e regra de interface.
    public const TEXTO_LONGO = 1000;

    // Coluna telefone foi criada como varchar(30).
    public const TELEFONE = 30;

    // Quantidades de estoque, previstas e de checklist: colunas decimal(12,3).
    // O teto de negocio fica bem abaixo do limite da coluna (999.999.999,999).
    public const QUANTIDADE = 999999;

    public const CASAS_QUANTIDADE = 3;

    // Custo unitario de material e valor de despesa, colunas decimal(12,2).
    public const VALOR = 9999999.99;

    // Valor aprovado do orcamento do projeto, coluna decimal(12,2).
    public const VALOR_ORCAMENTO = 99999999.99;

    // Valor da hora de trabalho, usado no calculo de horas extras.
    public const VALOR_HORA = 9999.99;

    public const CASAS_VALOR = 2;

    // Dimensao de peca na calculadora de fita de borda, em metros.
    public const DIMENSAO_PECA = 10;

    public const PECAS_IGUAIS = 9999;

    // Janela de datas aceitas. Evita ano digitado errado (ex. 20026) virar
    // registro valido e distorcer relatorios por periodo.
    public const DATA_MINIMA = '2000-01-01';

    public const DATA_MAXIMA = '2100-12-31';

    public static function quantidade(): array
    {
        return ['numeric', 'max:'.self::QUANTIDADE, 'decimal:0,'.self::CASAS_QUANTIDADE];
    }

    public static function valor(float $maximo = self::VALOR): array
    {
        return ['numeric', 'min:0', 'max:'.$maximo, 'decimal:0,'.self::CASAS_VALOR];
    }

    public static function data(): array
    {
        return ['date', 'after_or_equal:'.self::DATA_MINIMA, 'before_or_equal:'.self::DATA_MAXIMA];
    }
}
