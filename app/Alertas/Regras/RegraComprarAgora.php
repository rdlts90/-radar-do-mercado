<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;
use App\Alertas\TipoAlerta;

/**
 * O estoque cobre menos de 7 dias de venda. Sugere comprar o suficiente para 14 dias.
 * Valor (venda em risco) = venda média diária em R$ × dias que faltam para chegar a 7.
 * Estoque negativo conta como zero.
 */
final class RegraComprarAgora implements Regra
{
    public function __construct(
        private readonly int $janelaDias,
        private readonly float $coberturaMinimaDias,
        private readonly float $coberturaAlvoDias,
    ) {}

    public function avaliar(ProdutoAnalise $produto): ?Alerta
    {
        if ($produto->idadeDias === null) {
            return null;
        }

        // Produto novo: média só sobre os dias que ele existe.
        $dias = min($this->janelaDias, $produto->idadeDias + 1);
        $media = $produto->quantidadeEntre(0, $dias - 1) / $dias;
        if ($media <= 0) {
            return null; // não vende: não há o que repor (divisão por zero evitada)
        }

        $estoque = max(0.0, $produto->estoque);
        $cobertura = $estoque / $media;
        if ($cobertura >= $this->coberturaMinimaDias) {
            return null;
        }

        $quantidade = ceil(round($this->coberturaAlvoDias * $media - $estoque, 6));

        return new Alerta(TipoAlerta::ComprarAgora, $produto->codigo, $produto->nome,
            (int) round($media * $produto->precoCentavos * ($this->coberturaMinimaDias - $cobertura)),
            [
                'media_diaria' => $media,
                'dias_media' => $dias,
                'cobertura_dias' => $cobertura,
                'estoque' => $produto->estoque,
                'estoque_negativo' => $produto->estoque < 0,
                'quantidade_sugerida' => $quantidade,
                'custo_compra_centavos' => $produto->custoCentavos === null
                    ? null
                    : (int) round($quantidade * $produto->custoCentavos),
                'curva' => $produto->curva,
                'preco_centavos' => $produto->precoCentavos,
                'cobertura_minima_dias' => $this->coberturaMinimaDias,
                'cobertura_alvo_dias' => $this->coberturaAlvoDias,
            ],
        );
    }
}
