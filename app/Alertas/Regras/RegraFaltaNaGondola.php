<?php

namespace App\Alertas\Regras;

use App\Alertas\Alerta;
use App\Alertas\ProdutoAnalise;
use App\Alertas\TipoAlerta;

/**
 * Vendia em pelo menos 70% dos 28 dias antes de parar, está sem vender há 3 dias ou mais
 * e o sistema mostra estoque. Provável: produto acabou na prateleira ou está escondido.
 * Valor (venda em risco) = venda média diária em R$ × dias parados.
 */
final class RegraFaltaNaGondola implements Regra
{
    public function __construct(
        private readonly int $janelaDias,
        private readonly float $frequenciaMinima,
        private readonly int $diasSemVendaMinimo,
        private readonly int $diasSemVendaMaximo, // a partir daqui é "dinheiro parado"
    ) {}

    public function avaliar(ProdutoAnalise $produto): ?Alerta
    {
        if ($produto->estoque <= 0) {
            return null; // sem estoque no sistema: é ruptura de verdade, não falta na gôndola
        }

        $dias = $produto->diasSemVender();
        if ($dias === null || $dias < $this->diasSemVendaMinimo || $dias >= $this->diasSemVendaMaximo) {
            return null;
        }

        // Janela: os 28 dias que terminam no dia da última venda.
        $inicio = $dias;
        $fim = $dias + $this->janelaDias - 1;
        if ($produto->idadeDias < $fim) {
            return null; // produto novo: histórico curto demais para saber se vendia sempre
        }

        $diasComVenda = $produto->diasComVendaEntre($inicio, $fim);
        if ($diasComVenda < ceil(round($this->frequenciaMinima * $this->janelaDias, 6))) {
            return null;
        }

        $media = $produto->quantidadeEntre($inicio, $fim) / $this->janelaDias;

        return new Alerta(TipoAlerta::FaltaNaGondola, $produto->codigo, $produto->nome,
            (int) round($media * $produto->precoCentavos * $dias),
            [
                'dias_sem_venda' => $dias,
                'dias_com_venda' => $diasComVenda,
                'janela_dias' => $this->janelaDias,
                'media_diaria' => $media,
                'estoque' => $produto->estoque,
                'preco_centavos' => $produto->precoCentavos,
            ],
        );
    }
}
