<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ambiente extends Model
{
    /** @use HasFactory<\Database\Factories\AmbienteFactory> */
    use HasFactory;

    protected $table = 'ambientes';

    protected $fillable = [
        'projeto_id',
        'nome',
        'descricao',
    ];

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
