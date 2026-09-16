<?php

namespace App\Models;

use App\Services\ReconciliadorDeEstoqueProjeto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Projeto extends Model
{
    /** @use HasFactory<\Database\Factories\ProjetoFactory> */
    use HasFactory;

    protected $table = 'projetos';

    protected $fillable = [
        'cliente_id',
        'nome',
        'tipo_imovel',
        'status',
        'data_inicio',
        'previsao_entrega',
        'descricao',
        'valor_orcamento',
        'concluido_em',
    ];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'previsao_entrega' => 'date',
            'valor_orcamento' => 'decimal:2',
            'concluido_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Mantém concluido_em em sincronia com o status: preenche ao concluir,
        // limpa se o projeto sair do status 'concluido' (RF43).
        static::saving(function (Projeto $projeto): void {
            if (! $projeto->isDirty('status')) {
                return;
            }

            if ($projeto->status === 'concluido') {
                $projeto->concluido_em ??= now();
            } else {
                $projeto->concluido_em = null;
            }
        });

        // Reconciliação de estoque ao concluir (não roda na criação, só numa
        // transição real de status de um projeto já existente).
        static::updated(function (Projeto $projeto): void {
            if (! $projeto->wasChanged('status') || $projeto->status !== 'concluido') {
                return;
            }

            ReconciliadorDeEstoqueProjeto::reconciliar($projeto);
        });
    }

    // Situações do projeto, na ordem do ciclo de vida da marcenaria.
    public const STATUS = [
        'orcamento' => 'Orçamento',
        'producao' => 'Produção',
        'montagem' => 'Montagem',
        'concluido' => 'Concluído',
        'pausado' => 'Pausado',
    ];

    // Tipos de imóvel para classificação do projeto (RF21).
    public const TIPOS_IMOVEL = [
        'Apartamento',
        'Casa',
        'Comercial',
    ];

    public function rotuloStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function scopeComStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status, fn (Builder $q) => $q->where('status', $status));
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function ambientes(): HasMany
    {
        return $this->hasMany(Ambiente::class);
    }

    public function materiais(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'projeto_material')
            ->withPivot(['id', 'ambiente_id', 'quantidade_prevista', 'quantidade_reservada'])
            ->withTimestamps();
    }

    // Materiais vinculados agrupados para exibição: um bloco por ambiente, na
    // ordem em que os ambientes foram cadastrados, e os materiais sem ambiente
    // num bloco "Geral" no fim. Cada bloco é ['nome' => ..., 'materiais' => ...].
    public function materiaisPorAmbiente(): Collection
    {
        $porAmbiente = $this->materiais->groupBy(fn (Material $material) => $material->pivot->ambiente_id ?? 0);

        $blocos = $this->ambientes
            ->filter(fn (Ambiente $ambiente) => $porAmbiente->has($ambiente->id))
            ->map(fn (Ambiente $ambiente) => ['nome' => $ambiente->nome, 'materiais' => $porAmbiente[$ambiente->id]])
            ->values();

        if ($porAmbiente->has(0)) {
            $blocos->push(['nome' => 'Geral', 'materiais' => $porAmbiente[0]]);
        }

        return $blocos;
    }

    public function itensChecklist(): HasMany
    {
        return $this->hasMany(ItemChecklist::class);
    }

    public function despesas(): HasMany
    {
        return $this->hasMany(Despesa::class);
    }

    public function horasTrabalhadas(): HasMany
    {
        return $this->hasMany(HoraTrabalhada::class);
    }

    // Percentual de conclusão do checklist do projeto (itens concluídos / total).
    public function progressoChecklist(): int
    {
        $total = $this->itensChecklist->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round($this->itensChecklist->where('status', 'concluido')->count() / $total * 100);
    }

    // Todos os totais de custo são calculados ao vivo a partir dos dados
    // relacionados, nunca guardados em coluna (evita número desatualizado).

    // Custo previsto dos materiais vinculados (RF40): soma dos subtotais de
    // cada linha, já arredondados ao centavo, para o total bater exatamente com
    // a soma do que a tela e o relatório mostram linha a linha.
    public function custoMateriais(): float
    {
        return round((float) $this->materiais->sum(
            fn (Material $material) => $material->subtotalPrevistoNoProjeto()
        ), 2);
    }

    // Custo de mão de obra (RF35): total de horas trabalhadas no projeto x valor
    // da hora configurado (mesmo valor usado nas horas extras). Fechado no
    // centavo aqui, senão a fração atravessa o custo total e o deixa diferente
    // da soma dos componentes exibidos.
    public function custoMaoDeObra(): float
    {
        return round((float) $this->horasTrabalhadas->sum('quantidade_horas') * Configuracao::valorHora(), 2);
    }

    // Total das despesas adicionais do projeto (RF36). O valor da despesa já é
    // gravado com duas casas, o round aqui só descarta o ruído da soma binária.
    public function custoDespesas(): float
    {
        return round((float) $this->despesas->sum('valor'), 2);
    }

    // Custo total de deslocamento (RF37): despesas de tipo 'frete'.
    public function custoDeslocamento(): float
    {
        return round((float) $this->despesas
            ->where('tipo', Despesa::TIPO_DESLOCAMENTO)
            ->sum('valor'), 2);
    }

    // Custo total do projeto (RF41): materiais + mão de obra + despesas, todos
    // já fechados no centavo.
    public function custoTotal(): float
    {
        return round($this->custoMateriais() + $this->custoMaoDeObra() + $this->custoDespesas(), 2);
    }

    // Saldo do orçamento aprovado (RF40): valor aprovado menos o custo total.
    // Null quando não há orçamento aprovado informado.
    public function saldoOrcamento(): ?float
    {
        if ($this->valor_orcamento === null) {
            return null;
        }

        return (float) $this->valor_orcamento - $this->custoTotal();
    }
}
