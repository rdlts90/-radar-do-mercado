<?php

namespace Tests\Unit\Alertas;

use App\Alertas\Regras\RegraMargemCorroida;
use App\Alertas\TipoAlerta;
use PHPUnit\Framework\TestCase;

class RegraMargemCorroidaTest extends TestCase
{
    use ConstroiProduto;

    private function regra(): RegraMargemCorroida
    {
        return new RegraMargemCorroida(margemMinima: 0.15, quedaMinima: 0.05, margemAlvo: 0.20, diasParaValor: 30);
    }

    public function test_margem_abaixo_de_15_por_cento(): void
    {
        // Preço R$ 18,90, custo R$ 16,90 → margem 10,6%. Vende 3/dia.
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(0, 89, 3), preco: 1890, custo: 1690));

        $this->assertSame(TipoAlerta::MargemCorroida, $alerta->tipo);
        $this->assertSame('abaixo_da_minima', $alerta->dados['motivo']);
        $this->assertSame(2113, $alerta->dados['preco_sugerido_centavos']); // 16,90 / 0,80 = 21,125 → R$ 21,13
        $this->assertSame((2113 - 1890) * 90, $alerta->valorCentavos);     // 3/dia × 30 dias = 90 unidades
    }

    public function test_margem_de_15_por_cento_exatos_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto(preco: 1000, custo: 850)));
    }

    public function test_queda_de_5_pontos_apos_aumento_de_custo(): void
    {
        // Preço R$ 10,00. Custo foi de 7,00 (30%) para 7,50 (25%): caiu 5 pontos e ainda está acima de 15%.
        $produto = $this->produto(preco: 1000, custo: 750, custos: [[89, 700], [20, 750]]);

        $alerta = $this->regra()->avaliar($produto);

        $this->assertSame('queda', $alerta->dados['motivo']);
        $this->assertSame(700, $alerta->dados['custo_anterior_centavos']);
        $this->assertEqualsWithDelta(0.30, $alerta->dados['margem_alvo'], 1e-9); // volta à margem de antes
        $this->assertSame(1072, $alerta->dados['preco_sugerido_centavos']);      // 7,50 / 0,70 = 10,714 → R$ 10,72
    }

    public function test_queda_menor_que_5_pontos_nao_alerta(): void
    {
        $produto = $this->produto(preco: 1000, custo: 745, custos: [[89, 700], [20, 745]]);

        $this->assertNull($this->regra()->avaliar($produto));
    }

    public function test_custo_que_baixou_nao_conta_como_queda(): void
    {
        $produto = $this->produto(preco: 1000, custo: 700, custos: [[89, 800], [20, 700]]);

        $this->assertNull($this->regra()->avaliar($produto));
    }

    public function test_preco_zero_nao_divide_por_zero(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto(preco: 0, custo: 120)));
    }

    public function test_custo_ausente_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto(custo: null)));
    }

    public function test_vendendo_abaixo_do_custo_alerta(): void
    {
        $alerta = $this->regra()->avaliar($this->produto(preco: 1000, custo: 1100));

        $this->assertLessThan(0, $alerta->dados['margem']);
        $this->assertSame(1375, $alerta->dados['preco_sugerido_centavos']);
    }
}
