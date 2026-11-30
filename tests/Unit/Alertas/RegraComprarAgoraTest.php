<?php

namespace Tests\Unit\Alertas;

use App\Alertas\Regras\RegraComprarAgora;
use App\Alertas\TipoAlerta;
use PHPUnit\Framework\TestCase;

class RegraComprarAgoraTest extends TestCase
{
    use ConstroiProduto;

    private function regra(): RegraComprarAgora
    {
        return new RegraComprarAgora(janelaDias: 28, coberturaMinimaDias: 7, coberturaAlvoDias: 14);
    }

    public function test_estoque_para_menos_de_7_dias(): void
    {
        // Vende 4/dia, estoque 10 → cobre 2,5 dias. Para 14 dias: 56 − 10 = 46.
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(0, 89, 4), preco: 2790, custo: 2150, estoque: 10));

        $this->assertSame(TipoAlerta::ComprarAgora, $alerta->tipo);
        $this->assertEqualsWithDelta(2.5, $alerta->dados['cobertura_dias'], 1e-9);
        $this->assertSame(46.0, $alerta->dados['quantidade_sugerida']);
        $this->assertSame(46 * 2150, $alerta->dados['custo_compra_centavos']);
        $this->assertSame((int) round(4 * 2790 * 4.5), $alerta->valorCentavos); // 4/dia × R$ 27,90 × 4,5 dias
    }

    public function test_estoque_para_7_dias_exatos_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto($this->todoDia(0, 89, 2), estoque: 14)));
    }

    public function test_estoque_zerado(): void
    {
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(5, 89, 2), estoque: 0));

        $this->assertSame(0.0, $alerta->dados['cobertura_dias']);
    }

    public function test_estoque_negativo_conta_como_zero_e_avisa(): void
    {
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(0, 89, 1), estoque: -6));

        $this->assertSame(0.0, $alerta->dados['cobertura_dias']);
        $this->assertSame(14.0, $alerta->dados['quantidade_sugerida']);
        $this->assertTrue($alerta->dados['estoque_negativo']);
    }

    public function test_sem_vendas_nao_divide_por_zero(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([40 => 3], estoque: 0)));
        $this->assertNull($this->regra()->avaliar($this->produto([], custo: null, estoque: 0)));
    }

    public function test_produto_novo_usa_media_dos_dias_que_existe(): void
    {
        // Cadastrado há 9 dias (10 dias contando hoje), vende 3/dia, estoque 15 → cobre 5 dias.
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(0, 9, 3), estoque: 15, custos: [[9, 700]]));

        $this->assertEqualsWithDelta(3.0, $alerta->dados['media_diaria'], 1e-9);
        $this->assertSame(10, $alerta->dados['dias_media']);
    }

    public function test_custo_ausente_sugere_quantidade_sem_valor_de_compra(): void
    {
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(0, 89, 2), custo: null, estoque: 1));

        $this->assertNull($alerta->dados['custo_compra_centavos']);
        $this->assertSame(27.0, $alerta->dados['quantidade_sugerida']);
    }
}
