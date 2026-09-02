<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Projeto extends Model
{
    /** @use HasFactory<\Database\Factories\ProjetoFactory> */
    use HasFactory;

    protected $table = 'projetos';

    protected $fillable = [
        'cliente_id',
        'nome',
        'tipo_imovel',
        'data_inicio',
        'previsao_entrega',
        'descricao',
        'status',
        'valor_orcamento',
    ];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'previsao_entrega' => 'date',
            'valor_orcamento' => 'decimal:2',
        ];
    }

    // Situacoes possiveis de um projeto, na ordem do ciclo de vida.
    public const STATUS = [
        'orcamento' => 'Orçamento',
        'planejamento' => 'Planejamento',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluído',
        'pausado' => 'Pausado',
    ];

    public function rotuloStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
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
            ->withPivot(['quantidade_prevista', 'quantidade_reservada'])
            ->withTimestamps();
    }

    public function apontamentos(): HasMany
    {
        return $this->hasMany(ApontamentoHora::class);
    }

    public function itensChecklist(): HasMany
    {
        return $this->hasMany(ItemChecklist::class);
    }

    public function despesas(): HasMany
    {
        return $this->hasMany(DespesaProjeto::class);
    }

    public function calculosFita(): HasMany
    {
        return $this->hasMany(CalculoFita::class);
    }

    // Custo previsto dos materiais vinculados: soma de quantidade prevista x custo unitario.
    public function custoMateriais(): float
    {
        return (float) $this->materiais->sum(
            fn (Material $material) => (float) $material->pivot->quantidade_prevista * (float) $material->custo_unitario
        );
    }

    // Custo de mao de obra (RF35): horas apontadas no projeto x valor da hora.
    public function custoMaoDeObra(): float
    {
        return (float) $this->apontamentos->sum(fn (ApontamentoHora $a) => $a->valor());
    }

    // Total de despesas adicionais do projeto (RF36).
    public function custoDespesas(): float
    {
        return (float) $this->despesas->sum('valor');
    }

    // Custo total de deslocamento (RF37): frete + combustivel + viagem.
    public function custoDeslocamento(): float
    {
        return (float) $this->despesas
            ->whereIn('tipo', DespesaProjeto::TIPOS_DESLOCAMENTO)
            ->sum('valor');
    }

    // Custo total do projeto (RF41): materiais + mao de obra + despesas.
    public function custoTotal(): float
    {
        return $this->custoMateriais() + $this->custoMaoDeObra() + $this->custoDespesas();
    }

    // Saldo do orcamento aprovado (RF40): valor aprovado menos o custo total.
    public function saldoOrcamento(): ?float
    {
        if ($this->valor_orcamento === null) {
            return null;
        }

        return (float) $this->valor_orcamento - $this->custoTotal();
    }
}
