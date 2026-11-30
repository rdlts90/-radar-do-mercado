<?php

namespace App\Fontes;

use App\Fontes\Registros\CustoRegistro;
use App\Fontes\Registros\ProdutoRegistro;
use App\Fontes\Registros\VendaRegistro;
use Carbon\CarbonImmutable;

/**
 * De onde vêm os dados do mercado. Cada ERP vira um adaptador que implementa
 * esta interface; as regras de alerta nunca sabem qual ERP está por trás.
 *
 * Regra de ouro: o adaptador só LÊ. O sistema nunca escreve no ERP do cliente.
 */
interface FonteDeDados
{
    /** Nome curto gravado em importacoes.fonte (ex.: "ficticia", "csv"). */
    public function nome(): string;

    /** O "hoje" dos cálculos: normalmente o último dia com vendas. */
    public function dataReferencia(): CarbonImmutable;

    /** @return iterable<ProdutoRegistro> */
    public function produtos(): iterable;

    /** @return iterable<VendaRegistro> */
    public function vendas(): iterable;

    /** @return iterable<CustoRegistro> */
    public function historicoCustos(): iterable;
}
