<?php

namespace App\Alertas;

/**
 * Escolhe as ações principais da semana e soma os valores separados por natureza.
 */
final class Resumo
{
    public function __construct(
        private readonly int $quantidade,
        private readonly int $maximoPorTipo,
    ) {}

    /**
     * Pega os primeiros de cada tipo (na ordem do motor, que já prioriza a curva ABC),
     * ordena por valor e fica com os maiores.
     *
     * @param  list<Alerta>  $alertas  já ordenados pelo MotorDeAlertas
     * @return list<Alerta>
     */
    public function principais(array $alertas): array
    {
        $porTipo = [];
        $candidatos = [];
        foreach ($alertas as $alerta) {
            $tipo = $alerta->tipo->value;
            if (($porTipo[$tipo] ?? 0) < $this->maximoPorTipo) {
                $porTipo[$tipo] = ($porTipo[$tipo] ?? 0) + 1;
                $candidatos[] = $alerta;
            }
        }

        usort($candidatos, fn (Alerta $a, Alerta $b) => ($b->valorCentavos ?? -1) <=> ($a->valorCentavos ?? -1));

        return array_slice($candidatos, 0, $this->quantidade);
    }

    /**
     * Total de cada natureza, sem misturar: venda em risco, dinheiro parado e margem.
     *
     * @param  list<Alerta>  $alertas
     * @return array<string, int> natureza => centavos
     */
    public function totaisPorNatureza(array $alertas): array
    {
        $totais = array_fill_keys(array_map(fn ($n) => $n->value, Natureza::cases()), 0);
        foreach ($alertas as $alerta) {
            $totais[$alerta->natureza()->value] += $alerta->valorCentavos ?? 0;
        }

        return $totais;
    }
}
