<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoricoCusto extends Model
{
    protected $table = 'historico_custos';

    public $timestamps = false;

    protected $fillable = ['data', 'codigo', 'custo_centavos'];

    protected function casts(): array
    {
        return [
            'data' => 'immutable_date',
            'custo_centavos' => 'integer',
        ];
    }
}
