<?php

use App\Fontes\FonteDeDados;
use App\Fontes\Registros\CustoRegistro;
use App\Fontes\Registros\ProdutoRegistro;
use App\Fontes\Registros\VendaRegistro;
use Carbon\CarbonImmutable;

/**
 * Fonte de dados montada pelas frases "Dado" de um cenário.
 * Mais uma prova de que as regras não dependem de ERP: é só implementar FonteDeDados.
 */
final class FonteDoCenario implements FonteDeDados
{
    /**
     * @param  array<string, array{codigo: string, preco: int, custo: ?int, estoque: float, cadastro: int}>  $produtos  nome => dados
     * @param  array<string, array<int, float>>  $vendas  nome => [dias atrás => quantidade]
     * @param  array<string, list<array{int, int}>>  $custos  nome => [[dias atrás, centavos]]
     * @param  array<string, array<int, int>>  $precosDeVenda  nome => [dias atrás => centavos], quando não é o preço atual
     */
    public function __construct(
        private readonly CarbonImmutable $hoje,
        private readonly array $produtos,
        private readonly array $vendas,
        private readonly array $custos,
        private readonly array $precosDeVenda = [],
    ) {}

    public function nome(): string
    {
        return 'cenario';
    }

    public function dataReferencia(): CarbonImmutable
    {
        return $this->hoje;
    }

    public function produtos(): iterable
    {
        foreach ($this->produtos as $nome => $p) {
            yield new ProdutoRegistro($p['codigo'], $nome, $p['categoria'] ?? 'Cenário', $p['preco'], $p['custo'], $p['estoque']);
        }
    }

    public function vendas(): iterable
    {
        foreach ($this->vendas as $nome => $dias) {
            foreach ($dias as $diasAtras => $quantidade) {
                $p = $this->produtos[$nome];
                yield new VendaRegistro($this->hoje->subDays($diasAtras)->toDateString(), $p['codigo'], $quantidade, $this->precosDeVenda[$nome][$diasAtras] ?? $p['preco']);
            }
        }
    }

    public function historicoCustos(): iterable
    {
        foreach ($this->custos as $nome => $registros) {
            foreach ($registros as [$diasAtras, $centavos]) {
                yield new CustoRegistro($this->hoje->subDays($diasAtras)->toDateString(), $this->produtos[$nome]['codigo'], $centavos);
            }
        }
    }
}
