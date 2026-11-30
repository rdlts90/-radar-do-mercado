<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;
use App\Alertas\TipoAlerta;

/**
 * Margem sobre o preço abaixo de 15%, ou queda de 5 pontos ou mais depois de aumento de custo.
 * Sugere o preço que volta à margem alvo. Na queda, o alvo é a maior entre a configurada e a anterior.
 * Valor (margem) = quanto deixa de ganhar em 30 dias com o preço atual.
 */
final class RegraMargemCorroida implements Regra
{
    public function __construct(
        private readonly float $margemMinima,
        private readonly float $quedaMinima,
        private readonly float $margemAlvo,
        private readonly int $diasParaValor,
    ) {}

    public function avaliar(ProdutoAnalise $produto): ?Alerta
    {
        if ($produto->precoCentavos <= 0 || $produto->custoCentavos === null) {
            return null; // preço zerado ou custo ausente: não dá para calcular margem
        }

        $margem = self::margem($produto->precoCentavos, $produto->custoCentavos);

        $custoAnterior = $produto->custoAnterior();
        $margemAntes = null;
        if ($custoAnterior !== null && $custoAnterior < $produto->custoCentavos) {
            $margemAntes = self::margem($produto->precoCentavos, $custoAnterior);
        }

        $abaixoDaMinima = $margem < $this->margemMinima;
        $caiu = $margemAntes !== null && round($margemAntes - $margem, 6) >= $this->quedaMinima;

        if (! $abaixoDaMinima && ! $caiu) {
            return null;
        }

        $alvo = $caiu ? max($this->margemAlvo, $margemAntes) : $this->margemAlvo;
        $precoSugerido = (int) ceil(round($produto->custoCentavos / (1 - $alvo), 6));
        $quantidade = $produto->quantidadeEntre(0, $this->diasParaValor - 1);

        return new Alerta(TipoAlerta::MargemCorroida, $produto->codigo, $produto->nome,
            (int) round(($precoSugerido - $produto->precoCentavos) * $quantidade),
            [
                'motivo' => $caiu ? 'queda' : 'abaixo_da_minima',
                'margem' => $margem,
                'margem_antes' => $margemAntes,
                'custo_anterior_centavos' => $margemAntes === null ? null : $custoAnterior,
                'custo_centavos' => $produto->custoCentavos,
                'preco_centavos' => $produto->precoCentavos,
                'margem_minima' => $this->margemMinima,
                'margem_alvo' => $alvo,
                'preco_sugerido_centavos' => $precoSugerido,
                'quantidade_periodo' => $quantidade,
                'dias_periodo' => $this->diasParaValor,
            ],
        );
    }

    private static function margem(int $preco, int $custo): float
    {
        return ($preco - $custo) / $preco;
    }
}
