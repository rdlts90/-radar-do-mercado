<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = ['codigo', 'nome', 'categoria', 'preco_centavos', 'custo_centavos', 'estoque'];

    protected function casts(): array
    {
        return [
            'preco_centavos' => 'integer',
            'custo_centavos' => 'integer',
            'estoque' => 'float',
        ];
    }
}
