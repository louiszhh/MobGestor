<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemChecklist extends Model
{
    /** @use HasFactory<\Database\Factories\ItemChecklistFactory> */
    use HasFactory;

    protected $table = 'itens_checklist';

    protected $fillable = [
        'projeto_id',
        'ambiente_id',
        'material_id',
        'descricao',
        'quantidade_total',
        'quantidade_concluida',
        'status',
        'confirmado_por',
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

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }

    public function percentualConcluido(): int
    {
        $total = (float) $this->quantidade_total;

        if ($total <= 0) {
            return $this->status === 'concluido' ? 100 : 0;
        }

        return (int) min(100, round((float) $this->quantidade_concluida / $total * 100));
    }
}
