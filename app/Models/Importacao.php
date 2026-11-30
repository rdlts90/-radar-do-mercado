<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Importacao extends Model
{
    protected $table = 'importacoes';

    protected $fillable = ['fonte', 'data_referencia', 'produtos', 'vendas', 'custos'];

    protected function casts(): array
    {
        return [
            'data_referencia' => 'immutable_date',
            'produtos' => 'integer',
            'vendas' => 'integer',
            'custos' => 'integer',
        ];
    }

    public function ehDemonstracao(): bool
    {
        return $this->fonte === 'ficticia';
    }
}
