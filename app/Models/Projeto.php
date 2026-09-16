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

    // Custo previsto dos materiais vinculados: quantidade prevista x custo unitário (RF40).
    public function custoMateriais(): float
    {
        return (float) $this->materiais->sum(
            fn (Material $material) => (float) $material->pivot->quantidade_prevista * (float) $material->custo_unitario
        );
    }

    // Custo de mão de obra (RF35): total de horas trabalhadas no projeto x valor
    // da hora configurado (mesmo valor usado nas horas extras).
    public function custoMaoDeObra(): float
    {
        return (float) $this->horasTrabalhadas->sum('quantidade_horas') * Configuracao::valorHora();
    }

    // Total das despesas adicionais do projeto (RF36).
    public function custoDespesas(): float
    {
        return (float) $this->despesas->sum('valor');
    }

    // Custo total de deslocamento (RF37): despesas de tipo 'frete'.
    public function custoDeslocamento(): float
    {
        return (float) $this->despesas
            ->where('tipo', Despesa::TIPO_DESLOCAMENTO)
            ->sum('valor');
    }

    // Custo total do projeto (RF41): materiais + mão de obra + despesas.
    public function custoTotal(): float
    {
        return $this->custoMateriais() + $this->custoMaoDeObra() + $this->custoDespesas();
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
