<?php

namespace App\Alertas;

/**
 * Um produto com tudo o que as regras precisam, já carregado.
 * Datas viram "dias antes da data de referência" (0 = o próprio dia), então as regras
 * não dependem de calendário nem de banco.
 */
final class ProdutoAnalise
{
    /** @var list<array{int, int}> [dias atrás, custo em centavos], do mais antigo para o mais novo */
    public readonly array $custos;

    /** Dias desde o registro mais antigo (venda ou custo). null = sem histórico nenhum. */
    public readonly ?int $idadeDias;

    public readonly int $faturamentoCentavos;

    /** Classe A, B ou C. Preenchida pelo motor. */
    public ?string $curva = null;

    /**
     * @param  array<int, float>  $vendasPorDia  dias atrás => quantidade vendida
     * @param  list<array{int, int}>  $custos  [dias atrás, custo em centavos]
     * @param  int|null  $faturamentoCentavos  se null, calcula pelo preço atual
     */
    public function __construct(
        public readonly string $codigo,
        public readonly string $nome,
        public readonly string $categoria,
        public readonly int $precoCentavos,
        public readonly ?int $custoCentavos,
        public readonly float $estoque,
        public readonly array $vendasPorDia = [],
        array $custos = [],
        ?int $faturamentoCentavos = null,
    ) {
        usort($custos, fn ($a, $b) => $b[0] <=> $a[0]);
        $this->custos = $custos;

        $dias = [...array_keys(array_filter($vendasPorDia, fn ($q) => $q > 0)), ...array_column($custos, 0)];
        $this->idadeDias = $dias === [] ? null : max($dias);

        $this->faturamentoCentavos = $faturamentoCentavos
            ?? (int) round(array_sum($vendasPorDia) * $precoCentavos);
    }

    /** Dias desde a última venda. null = não vendeu nenhuma vez no período. */
    public function diasSemVender(): ?int
    {
        $dias = array_keys(array_filter($this->vendasPorDia, fn ($q) => $q > 0));

        return $dias === [] ? null : min($dias);
    }

    /** Quantidade vendida entre $de e $ate dias atrás (inclusive). */
    public function quantidadeEntre(int $de, int $ate): float
    {
        $total = 0.0;
        foreach ($this->vendasPorDia as $dia => $quantidade) {
            if ($dia >= $de && $dia <= $ate) {
                $total += $quantidade;
            }
        }

        return $total;
    }

    /** Em quantos dias houve venda entre $de e $ate dias atrás (inclusive). */
    public function diasComVendaEntre(int $de, int $ate): int
    {
        $dias = 0;
        foreach ($this->vendasPorDia as $dia => $quantidade) {
            if ($dia >= $de && $dia <= $ate && $quantidade > 0) {
                $dias++;
            }
        }

        return $dias;
    }

    /** O último custo diferente do atual no histórico. null se nunca mudou ou não há custo. */
    public function custoAnterior(): ?int
    {
        if ($this->custoCentavos === null) {
            return null;
        }

        foreach (array_reverse($this->custos) as [, $custo]) {
            if ($custo !== $this->custoCentavos) {
                return $custo;
            }
        }

        return null;
    }
}
