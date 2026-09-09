<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'status',
        'data_inicio',
        'previsao_entrega',
        'descricao',
    ];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'previsao_entrega' => 'date',
        ];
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
            ->withPivot(['quantidade_prevista', 'quantidade_reservada'])
            ->withTimestamps();
    }

    // Custo previsto dos materiais vinculados: quantidade prevista x custo unitário.
    public function custoMateriais(): float
    {
        return (float) $this->materiais->sum(
            fn (Material $material) => (float) $material->pivot->quantidade_prevista * (float) $material->custo_unitario
        );
    }
}
