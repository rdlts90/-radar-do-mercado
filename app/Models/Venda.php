<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venda extends Model
{
    protected $table = 'vendas';

    public $timestamps = false;

    protected $fillable = ['data', 'codigo', 'quantidade', 'preco_unitario_centavos'];

    protected function casts(): array
    {
        return [
            'data' => 'immutable_date',
            'quantidade' => 'float',
            'preco_unitario_centavos' => 'integer',
        ];
    }
}
