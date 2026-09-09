<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemChecklist extends Model
{
    /** @use HasFactory<\Database\Factories\ItemChecklistFactory> */
    use HasFactory;

    protected $table = 'checklist_itens';

    protected $fillable = [
        'projeto_id',
        'ambiente_id',
        'material_id',
        'descricao',
        'quantidade_total',
        'quantidade_concluida',
        'status',
        'responsavel_id',
        'confirmado_em',
    ];

    protected function casts(): array
    {
        return [
            'quantidade_total' => 'decimal:3',
            'quantidade_concluida' => 'decimal:3',
            'confirmado_em' => 'datetime',
        ];
    }

    public const STATUS = [
        'pendente' => 'Pendente',
        'em_andamento' => 'Em andamento',
        'concluido' => 'Concluído',
    ];

    public function rotuloStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    public function ambiente(): BelongsTo
    {
        return $this->belongsTo(Ambiente::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class, 'responsavel_id');
    }

    // Item medido por quantidade (tem material e meta) ou item de etapa simples
    // (só concluído/pendente).
    public function temQuantidade(): bool
    {
        return $this->quantidade_total !== null && (float) $this->quantidade_total > 0;
    }

    // Status derivado da quantidade concluída, quando o item tem meta.
    public function statusDerivado(float $quantidadeConcluida): string
    {
        if (! $this->temQuantidade()) {
            return $quantidadeConcluida > 0 ? 'concluido' : 'pendente';
        }

        if ($quantidadeConcluida >= (float) $this->quantidade_total) {
            return 'concluido';
        }

        return $quantidadeConcluida > 0 ? 'em_andamento' : 'pendente';
    }

    public function percentualConcluido(): int
    {
        if (! $this->temQuantidade()) {
            return $this->status === 'concluido' ? 100 : 0;
        }

        return (int) min(100, round((float) $this->quantidade_concluida / (float) $this->quantidade_total * 100));
    }
}
