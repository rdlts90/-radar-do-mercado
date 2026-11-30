<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;
use App\Alertas\TipoAlerta;

/**
 * Tem estoque e não vende há 30 dias ou mais.
 * Valor (dinheiro parado) = estoque × custo. Sem custo cadastrado, o valor fica em branco.
 */
final class RegraDinheiroParado implements Regra
{
    public function __construct(
        private readonly int $diasSemVendaMinimo,
    ) {}

    public function avaliar(ProdutoAnalise $produto): ?Alerta
    {
        if ($produto->estoque <= 0 || $produto->idadeDias === null) {
            return null; // sem estoque, ou sem histórico nenhum para saber há quanto tempo está ali
        }

        $nuncaVendeu = $produto->diasSemVender() === null;
        // Nunca vendeu: conta desde o primeiro registro (produto recém-cadastrado não entra).
        $dias = $nuncaVendeu ? $produto->idadeDias : $produto->diasSemVender();

        if ($dias < $this->diasSemVendaMinimo) {
            return null;
        }

        $valor = $produto->custoCentavos === null
            ? null
            : (int) round($produto->estoque * $produto->custoCentavos);

        return new Alerta(TipoAlerta::DinheiroParado, $produto->codigo, $produto->nome, $valor, [
            'dias_sem_venda' => $dias,
            'nunca_vendeu' => $nuncaVendeu,
            'estoque' => $produto->estoque,
            'custo_centavos' => $produto->custoCentavos,
        ]);
    }
}
