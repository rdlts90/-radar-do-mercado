<?php

namespace Tests\Unit\Alertas;

use App\Alertas\Regras\RegraDinheiroParado;
use App\Alertas\TipoAlerta;
use PHPUnit\Framework\TestCase;

class RegraDinheiroParadoTest extends TestCase
{
    use ConstroiProduto;

    private function regra(): RegraDinheiroParado
    {
        return new RegraDinheiroParado(diasSemVendaMinimo: 30);
    }

    public function test_sem_vender_ha_30_dias_com_estoque(): void
    {
        $alerta = $this->regra()->avaliar($this->produto([30 => 1, 60 => 2], custo: 1400, estoque: 48));

        $this->assertSame(TipoAlerta::DinheiroParado, $alerta->tipo);
        $this->assertSame(67200, $alerta->valorCentavos); // 48 × R$ 14,00
        $this->assertSame(30, $alerta->dados['dias_sem_venda']);
        $this->assertFalse($alerta->dados['nunca_vendeu']);
    }

    public function test_29_dias_sem_vender_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([29 => 1])));
    }

    public function test_nunca_vendeu_conta_desde_o_cadastro(): void
    {
        $alerta = $this->regra()->avaliar($this->produto([], custo: 2200, estoque: 12));

        $this->assertSame(26400, $alerta->valorCentavos);
        $this->assertSame(89, $alerta->dados['dias_sem_venda']);
        $this->assertTrue($alerta->dados['nunca_vendeu']);
    }

    public function test_produto_novo_sem_venda_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([], custos: [[5, 700]])));
    }

    public function test_sem_historico_nenhum_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([], custo: null)));
    }

    public function test_custo_ausente_alerta_sem_valor(): void
    {
        $alerta = $this->regra()->avaliar($this->produto([40 => 1], custo: null));

        $this->assertNotNull($alerta);
        $this->assertNull($alerta->valorCentavos);
    }

    public function test_sem_estoque_ou_estoque_negativo_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([40 => 1], estoque: 0)));
        $this->assertNull($this->regra()->avaliar($this->produto([40 => 1], estoque: -5)));
    }
}
