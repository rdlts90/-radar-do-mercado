<?php

namespace Tests\Unit;

use App\Fontes\FonteFicticia;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class FonteFicticiaTest extends TestCase
{
    private const SEMENTE = 20261127;

    private const REFERENCIA = '2026-11-27';

    private function fonte(int $semente = self::SEMENTE): FonteFicticia
    {
        return new FonteFicticia($semente, CarbonImmutable::parse(self::REFERENCIA));
    }

    private function codigo(string $caso): string
    {
        return FonteFicticia::CASOS[$caso];
    }

    /** @return array<string, float> data => quantidade vendida do produto */
    private function vendasPorDia(FonteFicticia $fonte, string $codigo): array
    {
        $dias = [];
        foreach ($fonte->vendas() as $venda) {
            if ($venda->codigo === $codigo) {
                $dias[$venda->data] = ($dias[$venda->data] ?? 0) + $venda->quantidade;
            }
        }

        return $dias;
    }

    private function diasSemVender(FonteFicticia $fonte, string $codigo): ?int
    {
        $dias = array_keys($this->vendasPorDia($fonte, $codigo));
        if ($dias === []) {
            return null;
        }

        return (int) CarbonImmutable::parse(max($dias))->diffInDays(CarbonImmutable::parse(self::REFERENCIA));
    }

    private function produto(FonteFicticia $fonte, string $codigo)
    {
        foreach ($fonte->produtos() as $produto) {
            if ($produto->codigo === $codigo) {
                return $produto;
            }
        }
        $this->fail("Produto {$codigo} não encontrado");
    }

    /** @return list<array{string, int}> [data, custo] em ordem de data */
    private function custos(FonteFicticia $fonte, string $codigo): array
    {
        $custos = [];
        foreach ($fonte->historicoCustos() as $custo) {
            if ($custo->codigo === $codigo) {
                $custos[] = [$custo->data, $custo->custoCentavos];
            }
        }
        sort($custos);

        return $custos;
    }

    public function test_mesma_semente_gera_exatamente_os_mesmos_dados(): void
    {
        $a = $this->fonte();
        $b = $this->fonte();

        $this->assertEquals($a->produtos(), $b->produtos());
        $this->assertEquals($a->vendas(), $b->vendas());
        $this->assertEquals($a->historicoCustos(), $b->historicoCustos());
    }

    public function test_semente_diferente_gera_dados_diferentes(): void
    {
        $this->assertNotEquals($this->fonte()->vendas(), $this->fonte(1)->vendas());
    }

    public function test_tem_cerca_de_200_produtos_com_codigo_unico(): void
    {
        $codigos = array_map(fn ($p) => $p->codigo, $this->fonte()->produtos());

        $this->assertGreaterThanOrEqual(180, count($codigos));
        $this->assertLessThanOrEqual(220, count($codigos));
        $this->assertSame(count($codigos), count(array_unique($codigos)));
    }

    public function test_vendas_cobrem_90_dias_ate_a_data_de_referencia(): void
    {
        $datas = array_map(fn ($v) => $v->data, $this->fonte()->vendas());

        $this->assertSame('2026-08-30', min($datas));
        $this->assertSame(self::REFERENCIA, max($datas));
        $this->assertCount(90, array_unique($datas));
    }

    public function test_todos_os_casos_plantados_existem(): void
    {
        $codigos = array_map(fn ($p) => $p->codigo, $this->fonte()->produtos());

        foreach (FonteFicticia::CASOS as $caso => $codigo) {
            $this->assertContains($codigo, $codigos, "Caso {$caso} não foi plantado");
        }
    }

    public function test_casos_de_falta_na_gondola(): void
    {
        $fonte = $this->fonte();

        $this->assertSame(4, $this->diasSemVender($fonte, $this->codigo('falta_leite')));
        $this->assertGreaterThan(0, $this->produto($fonte, $this->codigo('falta_leite'))->estoque);

        $this->assertSame(3, $this->diasSemVender($fonte, $this->codigo('falta_pao_forma')));
        $this->assertGreaterThan(0, $this->produto($fonte, $this->codigo('falta_pao_forma'))->estoque);

        // Quase: parou há 4 dias, mas vendeu em só 19 dos 28 dias antes de parar (68%).
        $codigo = $this->codigo('quase_falta');
        $this->assertSame(4, $this->diasSemVender($fonte, $codigo));
        $vendas = $this->vendasPorDia($fonte, $codigo);
        $diasComVenda = 0;
        for ($o = 4; $o <= 31; $o++) {
            $data = CarbonImmutable::parse(self::REFERENCIA)->subDays($o)->toDateString();
            $diasComVenda += isset($vendas[$data]) ? 1 : 0;
        }
        $this->assertSame(19, $diasComVenda);
    }

    public function test_casos_de_dinheiro_parado(): void
    {
        $fonte = $this->fonte();

        $this->assertSame(75, $this->diasSemVender($fonte, $this->codigo('parado_panetone')));
        $this->assertSame(48.0, $this->produto($fonte, $this->codigo('parado_panetone'))->estoque);

        $this->assertNull($this->diasSemVender($fonte, $this->codigo('parado_kit_presente')));
        $this->assertSame(29, $this->diasSemVender($fonte, $this->codigo('quase_parado')));
    }

    public function test_casos_de_margem(): void
    {
        $fonte = $this->fonte();

        $cafe = $this->produto($fonte, $this->codigo('margem_baixa_cafe'));
        $this->assertLessThan(0.15, ($cafe->precoCentavos - $cafe->custoCentavos) / $cafe->precoCentavos);

        $oleo = $this->custos($fonte, $this->codigo('margem_queda_oleo'));
        $this->assertSame([620, 710], array_column($oleo, 1));

        $feijao = $this->custos($fonte, $this->codigo('quase_margem'));
        $this->assertSame([779, 824], array_column($feijao, 1));
    }

    public function test_casos_de_comprar_agora(): void
    {
        $fonte = $this->fonte();

        $this->assertSame(0.0, $this->produto($fonte, $this->codigo('comprar_acucar_zerado'))->estoque);

        foreach (['comprar_arroz' => [0, 7], 'comprar_fermento' => [0, 7], 'quase_comprar' => [7, 14]] as $caso => [$min, $max]) {
            $codigo = $this->codigo($caso);
            $vendas = $this->vendasPorDia($fonte, $codigo);
            $total = 0;
            for ($o = 0; $o < 28; $o++) {
                $total += $vendas[CarbonImmutable::parse(self::REFERENCIA)->subDays($o)->toDateString()] ?? 0;
            }
            $cobertura = $this->produto($fonte, $codigo)->estoque / ($total / 28);
            $this->assertGreaterThan($min, $cobertura, $caso);
            $this->assertLessThan($max, $cobertura, $caso);
        }
    }

    public function test_casos_de_borda(): void
    {
        $fonte = $this->fonte();

        $this->assertNull($this->produto($fonte, $this->codigo('sem_custo'))->custoCentavos);
        $this->assertSame([], $this->custos($fonte, $this->codigo('sem_custo')));
        $this->assertLessThan(0, $this->produto($fonte, $this->codigo('estoque_negativo'))->estoque);
        $this->assertSame(0, $this->produto($fonte, $this->codigo('preco_zero'))->precoCentavos);

        $this->assertSame('2026-11-17', $this->custos($fonte, $this->codigo('novo_iogurte'))[0][0]);
        $this->assertSame('2026-11-22', $this->custos($fonte, $this->codigo('novo_sem_venda'))[0][0]);
        $this->assertNull($this->diasSemVender($fonte, $this->codigo('novo_sem_venda')));

        $this->assertNotEmpty($this->vendasPorDia($fonte, FonteFicticia::CODIGO_SEM_CADASTRO));
    }

    public function test_produtos_comuns_tem_margem_saudavel_e_custo(): void
    {
        foreach ($this->fonte()->produtos() as $produto) {
            if (in_array($produto->codigo, FonteFicticia::CASOS, true)) {
                continue;
            }
            $this->assertNotNull($produto->custoCentavos);
            $margem = ($produto->precoCentavos - $produto->custoCentavos) / $produto->precoCentavos;
            $this->assertGreaterThanOrEqual(0.18, $margem, $produto->nome);
        }
    }
}
