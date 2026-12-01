<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;
use App\Alertas\TipoAlerta;

/**
 * O estoque dá para mais dias de venda do que a validade típica da categoria.
 * Excedente = estoque − venda média diária × validade. Valor (dinheiro parado) = excedente × custo.
 * Categoria sem validade configurada não entra. Sem custo cadastrado, o valor fica em branco.
 */
final class RegraRiscoDeVencimento implements Regra
{
    /** @param array<string, int> $validadeDias  categoria => dias de validade típica */
    public function __construct(
        private readonly int $janelaDias,
        private readonly array $validadeDias,
    ) {}

    public function avaliar(ProdutoAnalise $produto): ?Alerta
    {
        $validade = $this->validadeDias[$produto->categoria] ?? null;
        if ($validade === null || $produto->idadeDias === null || $produto->estoque <= 0) {
            return null;
        }

        // Produto novo: média só sobre os dias que ele existe (igual a "Comprar agora").
        $dias = min($this->janelaDias, $produto->idadeDias + 1);
        $media = $produto->quantidadeEntre(0, $dias - 1) / $dias;
        if ($media <= 0) {
            return null; // não vende: é caso de "Dinheiro parado"
        }

        $excedente = round($produto->estoque - $media * $validade, 6);
        if ($excedente <= 0) {
            return null;
        }

        $valor = $produto->custoCentavos === null ? null : (int) round($excedente * $produto->custoCentavos);

        return new Alerta(TipoAlerta::RiscoDeVencimento, $produto->codigo, $produto->nome, $valor, [
            'categoria' => $produto->categoria,
            'validade_dias' => $validade,
            'media_diaria' => $media,
            'dias_media' => $dias,
            'estoque' => $produto->estoque,
            'cobertura_dias' => $produto->estoque / $media,
            'excedente' => $excedente,
            'custo_centavos' => $produto->custoCentavos,
        ]);
    }
}
