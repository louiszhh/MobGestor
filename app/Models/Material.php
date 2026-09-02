<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    /** @use HasFactory<\Database\Factories\MaterialFactory> */
    use HasFactory;

    protected $table = 'materiais';

    protected $fillable = [
        'nome',
        'categoria',
        'especificacao',
        'codigo',
        'unidade',
        'estoque_atual',
        'estoque_minimo',
        'custo_unitario',
        'localizacao',
    ];

    protected function casts(): array
    {
        return [
            'estoque_atual' => 'decimal:3',
            'estoque_minimo' => 'decimal:3',
            'custo_unitario' => 'decimal:2',
        ];
    }

    // Oito categorias que cobrem os RF01 a RF10 (ver secao 5C do CLAUDE.md).
    public const CATEGORIAS = [
        'Chapas',
        'Ferragens',
        'Parafusos',
        'Fita de Borda',
        'Acabamentos',
        'Puxadores',
        'LEDs',
        'Perfis para Portas',
    ];

    // Situacao do estoque a partir da quantidade atual e do minimo, usada na listagem.
    public function situacaoEstoque(): string
    {
        if ((float) $this->estoque_atual <= 0) {
            return 'sem_estoque';
        }

        if ((float) $this->estoque_atual <= (float) $this->estoque_minimo) {
            return 'baixo';
        }

        return 'disponivel';
    }

    public function rotuloSituacaoEstoque(): string
    {
        return match ($this->situacaoEstoque()) {
            'sem_estoque' => 'Sem estoque',
            'baixo' => 'Estoque baixo',
            default => 'Disponível',
        };
    }

    public function scopeDaCategoria(Builder $query, ?string $categoria): Builder
    {
        return $query->when(
            $categoria,
            fn (Builder $q) => $q->where('categoria', $categoria)
        );
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class);
    }
}
