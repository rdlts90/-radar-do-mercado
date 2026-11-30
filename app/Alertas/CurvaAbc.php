<?php

namespace App\Alertas;

/**
 * Classifica os produtos pelo faturamento: A = os que somam os primeiros 80%,
 * B = os próximos 15%, C = o resto (inclusive quem não faturou nada).
 */
final class CurvaAbc
{
    public function __construct(
        private readonly float $limiteA,
        private readonly float $limiteB,
    ) {}

    /** @param list<ProdutoAnalise> $produtos  preenche ->curva de cada um */
    public function classificar(array $produtos): void
    {
        $total = array_sum(array_map(fn ($p) => $p->faturamentoCentavos, $produtos));

        usort($produtos, fn ($a, $b) => [$b->faturamentoCentavos, $a->codigo] <=> [$a->faturamentoCentavos, $b->codigo]);

        $acumulado = 0;
        foreach ($produtos as $produto) {
            if ($total <= 0 || $produto->faturamentoCentavos <= 0) {
                $produto->curva = 'C';

                continue;
            }

            $antes = $acumulado / $total;
            $produto->curva = $antes < $this->limiteA ? 'A' : ($antes < $this->limiteB ? 'B' : 'C');
            $acumulado += $produto->faturamentoCentavos;
        }
    }
}
