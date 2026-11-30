<?php

namespace Tests\Unit\Alertas;

use App\Alertas\Regras\RegraFaltaNaGondola;
use App\Alertas\TipoAlerta;
use PHPUnit\Framework\TestCase;

class RegraFaltaNaGondolaTest extends TestCase
{
    use ConstroiProduto;

    private function regra(): RegraFaltaNaGondola
    {
        return new RegraFaltaNaGondola(janelaDias: 28, frequenciaMinima: 0.70, diasSemVendaMinimo: 3, diasSemVendaMaximo: 30);
    }

    public function test_vendia_todo_dia_e_parou_ha_3_dias_com_estoque(): void
    {
        // Vende 2 por dia de 3 a 89 dias atrás; nada nos últimos 3 dias (0, 1, 2).
        $alerta = $this->regra()->avaliar($this->produto($this->todoDia(3, 89, 2), preco: 500));

        $this->assertSame(TipoAlerta::FaltaNaGondola, $alerta->tipo);
        $this->assertSame(3, $alerta->dados['dias_sem_venda']);
        $this->assertSame(28, $alerta->dados['dias_com_venda']);
        $this->assertSame(3000, $alerta->valorCentavos); // 2/dia × R$ 5,00 × 3 dias
    }

    public function test_parado_so_ha_2_dias_nao_alerta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto($this->todoDia(2, 89))));
    }

    public function test_sem_estoque_no_sistema_nao_e_falta_na_gondola(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto($this->todoDia(5, 89), estoque: 0)));
        $this->assertNull($this->regra()->avaliar($this->produto($this->todoDia(5, 89), estoque: -3)));
    }

    public function test_frequencia_no_limite_de_70_por_cento(): void
    {
        // Janela = dias 3 a 30. Vende em 20 desses 28 dias (71%): alerta.
        $vinte = array_fill_keys([...range(3, 22), 40, 50], 1);
        $this->assertNotNull($this->regra()->avaliar($this->produto($vinte)));

        // Vende em 19 dias (68%): não alerta.
        $dezenove = array_fill_keys([...range(3, 21), 40, 50], 1);
        $this->assertNull($this->regra()->avaliar($this->produto($dezenove)));
    }

    public function test_parado_ha_30_dias_ou_mais_vira_dinheiro_parado_e_nao_falta(): void
    {
        $this->assertNotNull($this->regra()->avaliar($this->produto($this->todoDia(29, 89))));
        $this->assertNull($this->regra()->avaliar($this->produto($this->todoDia(30, 89))));
    }

    public function test_produto_novo_sem_28_dias_de_historico_nao_alerta(): void
    {
        $novo = $this->produto($this->todoDia(3, 15), custos: [[15, 700]]);

        $this->assertNull($this->regra()->avaliar($novo));
    }

    public function test_nunca_vendeu_nao_e_falta(): void
    {
        $this->assertNull($this->regra()->avaliar($this->produto([])));
    }
}
