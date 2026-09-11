<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    // Unidades de medida aceitas. Lista fixa, nao texto livre: a calculadora de
    // fita de borda (RF38/RF39) e a regra de quantidade fracionada dependem de
    // comparar a unidade com 'm', entao variacao de grafia quebraria as duas.
    public const UNIDADES = [
        'un',
        'm',
        'par',
    ];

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

    // Materiais cuja situacaoEstoque() não é 'disponivel' (estoque baixo ou
    // zerado), usada no indicador de alerta do dashboard (RF42).
    public function scopeEstoqueEmAlerta(Builder $query): Builder
    {
        return $query->whereColumn('estoque_atual', '<=', 'estoque_minimo');
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class);
    }

    public function projetos(): BelongsToMany
    {
        return $this->belongsToMany(Projeto::class, 'projeto_material')
            ->withPivot(['quantidade_prevista', 'quantidade_reservada'])
            ->withTimestamps();
    }

    // Soma do que ja esta reservado deste material em projetos que ainda nao
    // foram concluidos nem pausados (RF23). Projetos concluidos ou pausados
    // liberam a reserva.
    public function quantidadeReservadaEmProjetosAtivos(?int $ignorarProjetoId = null): float
    {
        return (float) DB::table('projeto_material')
            ->join('projetos', 'projetos.id', '=', 'projeto_material.projeto_id')
            ->where('projeto_material.material_id', $this->id)
            ->whereNotIn('projetos.status', ['concluido', 'pausado'])
            ->when($ignorarProjetoId, fn ($q) => $q->where('projeto_material.projeto_id', '!=', $ignorarProjetoId))
            ->sum('projeto_material.quantidade_reservada');
    }

    // Disponibilidade real para reservar em um novo vinculo (RF23): estoque
    // atual menos o que ja esta reservado em outros projetos ativos.
    public function quantidadeDisponivelParaReserva(?int $ignorarProjetoId = null): float
    {
        return (float) $this->estoque_atual - $this->quantidadeReservadaEmProjetosAtivos($ignorarProjetoId);
    }
}
