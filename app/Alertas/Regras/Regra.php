<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;

interface Regra
{
    /** Devolve o alerta do produto, ou null se está tudo bem. */
    public function avaliar(ProdutoAnalise $produto): ?Alerta;
}
