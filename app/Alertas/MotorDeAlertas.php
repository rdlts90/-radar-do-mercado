<?php

namespace App\Alertas;

use App\Alertas\Regras\RegraComprarAgora;
use App\Alertas\Regras\RegraDinheiroParado;
use App\Alertas\Regras\RegraFaltaNaGondola;
use App\Alertas\Regras\RegraMargemCorroida;
use App\Alertas\Regras\RegraRiscoDeVencimento;

/**
 * Roda as 5 regras sobre os produtos e devolve os alertas em ordem de prioridade:
 * por tipo; dentro de "Comprar agora", curva A primeiro; nos demais, maior valor primeiro.
 */
final class MotorDeAlertas
{
    /** @param array<string, array<string, int|float>> $config  config('mercado.alertas') */
    public function __construct(private readonly array $config) {}

    /**
     * @param  list<ProdutoAnalise>  $produtos
     * @return list<Alerta>
     */
    public function avaliar(array $produtos): array
    {
        $c = $this->config;

        (new CurvaAbc($c['curva_abc']['limite_a'], $c['curva_abc']['limite_b']))->classificar($produtos);

        $regras = [
            new RegraFaltaNaGondola(
                $c['falta_na_gondola']['janela_dias'],
                $c['falta_na_gondola']['frequencia_minima'],
                $c['falta_na_gondola']['dias_sem_venda'],
                $c['dinheiro_parado']['dias_sem_venda'],
            ),
            new RegraDinheiroParado($c['dinheiro_parado']['dias_sem_venda']),
            new RegraRiscoDeVencimento(
                $c['risco_de_vencimento']['janela_dias'],
                $c['risco_de_vencimento']['validade_dias'],
            ),
            new RegraMargemCorroida(
                $c['margem_corroida']['minima'],
                $c['margem_corroida']['queda_minima'],
                $c['margem_corroida']['alvo'],
                $c['margem_corroida']['dias_para_valor'],
            ),
            new RegraComprarAgora(
                $c['comprar_agora']['janela_dias'],
                $c['comprar_agora']['cobertura_minima_dias'],
                $c['comprar_agora']['cobertura_alvo_dias'],
            ),
        ];

        $alertas = [];
        foreach ($produtos as $produto) {
            $doProduto = [];
            foreach ($regras as $regra) {
                if ($alerta = $regra->avaliar($produto)) {
                    $doProduto[$alerta->tipo->value] = $alerta;
                }
            }
            // Parou de vender: a ação é conferir a prateleira, não dar desconto.
            if (isset($doProduto[TipoAlerta::FaltaNaGondola->value])) {
                unset($doProduto[TipoAlerta::RiscoDeVencimento->value]);
            }
            array_push($alertas, ...array_values($doProduto));
        }

        usort($alertas, fn (Alerta $a, Alerta $b) => $this->chave($a) <=> $this->chave($b));

        return $alertas;
    }

    /** Chave de ordenação: menor vem primeiro. */
    private function chave(Alerta $alerta): array
    {
        $ordemTipo = array_search($alerta->tipo, TipoAlerta::cases(), true);
        $curva = $alerta->tipo === TipoAlerta::ComprarAgora ? ($alerta->dados['curva'] ?? 'Z') : '';

        return [$ordemTipo, $curva, -($alerta->valorCentavos ?? -1), $alerta->codigo];
    }
}
