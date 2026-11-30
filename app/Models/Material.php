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

    // Preenchimento da barra de nivel de estoque na listagem, de 0 a 100.
    // Referencia: 3x o estoque minimo enche a barra, entao um item no limite do
    // minimo aparece com cerca de um terco. Sem minimo definido, qualquer
    // quantidade positiva enche a barra. O piso de 6% mantem visivel a cor da
    // situacao mesmo com estoque zerado.
    public function percentualNivelEstoque(): int
    {
        $atual = (float) $this->estoque_atual;
        $minimo = (float) $this->estoque_minimo;

        if ($atual <= 0) {
            return 6;
        }

        $proporcao = $minimo > 0 ? $atual / ($minimo * 3) : 1;

        return (int) round(max(0.06, min(1, $proporcao)) * 100);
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

    // Subtotal desta linha do projeto: quantidade prevista x custo unitario,
    // arredondado ao centavo. O arredondamento acontece aqui, e nao so no total,
    // porque quem confere o documento soma os subtotais impressos e tem que
    // chegar no mesmo total (RF40). Exige o material carregado pela relacao
    // com o projeto, que e de onde vem a quantidade prevista.
    public function subtotalPrevistoNoProjeto(): float
    {
        return round((float) $this->pivot->quantidade_prevista * (float) $this->custo_unitario, 2);
    }

    // Soma do que ja esta reservado deste material em projetos que ainda nao
    // foram concluidos nem pausados (RF23). Projetos concluidos ou pausados
    // liberam a reserva. Um mesmo projeto pode ter mais de uma linha do mesmo
    // material (uma por ambiente), e todas elas contam.
    public function quantidadeReservadaEmProjetosAtivos(): float
    {
        return (float) DB::table('projeto_material')
            ->join('projetos', 'projetos.id', '=', 'projeto_material.projeto_id')
            ->where('projeto_material.material_id', $this->id)
            ->whereNotIn('projetos.status', ['concluido', 'pausado'])
            ->sum('projeto_material.quantidade_reservada');
    }

    // Disponibilidade real para reservar em um novo vinculo (RF23): estoque
    // atual menos tudo que ja esta reservado em projetos ativos, inclusive no
    // proprio projeto que esta recebendo o vinculo.
    public function quantidadeDisponivelParaReserva(): float
    {
        return (float) $this->estoque_atual - $this->quantidadeReservadaEmProjetosAtivos();
    }
}
