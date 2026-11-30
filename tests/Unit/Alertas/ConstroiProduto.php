<?php

namespace Tests\Unit\Alertas;

use App\Alertas\ProdutoAnalise;

trait ConstroiProduto
{
    /**
     * Produto de teste. Por padrão: R$ 10,00, custo R$ 7,00, estoque 10, cadastrado há 89 dias.
     *
     * @param  array<int, float>  $vendas  dias atrás => quantidade
     * @param  list<array{int, int}>|null  $custos  [dias atrás, centavos]
     */
    private function produto(
        array $vendas = [],
        int $preco = 1000,
        ?int $custo = 700,
        float $estoque = 10,
        ?array $custos = null,
        string $codigo = '1',
    ): ProdutoAnalise {
        $custos ??= $custo === null ? [] : [[89, $custo]];

        return new ProdutoAnalise($codigo, 'Produto teste', 'Teste', $preco, $custo, $estoque, $vendas, $custos);
    }

    /** @return array<int, float> vende $quantidade por dia, de $de até $ate dias atrás */
    private function todoDia(int $de, int $ate, float $quantidade = 1): array
    {
        return array_fill_keys(range($de, $ate), $quantidade);
    }
}
