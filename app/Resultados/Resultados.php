<?php

namespace App\Resultados;

/** O que a tela de resultados mostra. */
final readonly class Resultados
{
    /**
     * @param  list<Resultado>  $itens  resolvidos (maior valor primeiro) e depois os que saíram sem prova
     * @param  int  $abertos  alertas fotografados antes de hoje que continuam abertos
     * @param  array<string, int>  $totais  natureza => centavos (só dos resolvidos)
     */
    public function __construct(
        public array $itens,
        public int $abertos,
        public array $totais,
    ) {}

    public function temGanho(): bool
    {
        return array_sum($this->totais) > 0;
    }
}
