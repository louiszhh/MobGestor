<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentacaoEstoque extends Model
{
    protected $table = 'movimentacoes_estoque';

    protected $fillable = [
        'material_id',
        'tipo',
        'quantidade',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
        ];
    }

    public const TIPO_ENTRADA = 'entrada';
    public const TIPO_SAIDA = 'saida';

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
