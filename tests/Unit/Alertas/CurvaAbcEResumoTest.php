<?php

namespace Tests\Unit\Alertas;

use App\Alertas\Alerta;
use App\Alertas\CurvaAbc;
use App\Alertas\ProdutoAnalise;
use App\Alertas\Resumo;
use App\Alertas\TipoAlerta;
use PHPUnit\Framework\TestCase;

class CurvaAbcEResumoTest extends TestCase
{
    private function comFaturamento(string $codigo, int $centavos): ProdutoAnalise
    {
        return new ProdutoAnalise($codigo, $codigo, 'Teste', 100, 50, 1, [], [], $centavos);
    }

    public function test_curva_abc_80_15_5(): void
    {
        // Total 100: A = primeiros 80, B = próximos 15, C = resto e quem não faturou.
        $produtos = [
            $this->comFaturamento('a1', 50), $this->comFaturamento('a2', 30),
            $this->comFaturamento('b1', 10), $this->comFaturamento('b2', 5),
            $this->comFaturamento('c1', 5), $this->comFaturamento('c2', 0),
        ];

        (new CurvaAbc(0.80, 0.95))->classificar($produtos);

        $this->assertSame(['A', 'A', 'B', 'B', 'C', 'C'], array_map(fn ($p) => $p->curva, $produtos));
    }

    public function test_curva_sem_faturamento_nenhum_nao_divide_por_zero(): void
    {
        $produtos = [$this->comFaturamento('x', 0)];

        (new CurvaAbc(0.80, 0.95))->classificar($produtos);

        $this->assertSame('C', $produtos[0]->curva);
    }

    private function alerta(TipoAlerta $tipo, string $codigo, ?int $valor): Alerta
    {
        return new Alerta($tipo, $codigo, $codigo, $valor, []);
    }

    public function test_resumo_pega_ate_2_por_tipo_e_os_5_maiores(): void
    {
        $alertas = [
            $this->alerta(TipoAlerta::FaltaNaGondola, 'f1', 9000),
            $this->alerta(TipoAlerta::FaltaNaGondola, 'f2', 8000),
            $this->alerta(TipoAlerta::FaltaNaGondola, 'f3', 7000), // terceiro do tipo: fica fora
            $this->alerta(TipoAlerta::DinheiroParado, 'd1', 100),
            $this->alerta(TipoAlerta::MargemCorroida, 'm1', 5000),
            $this->alerta(TipoAlerta::ComprarAgora, 'c1', 200),   // curva A, vem primeiro do motor
            $this->alerta(TipoAlerta::ComprarAgora, 'c2', 6000),
            $this->alerta(TipoAlerta::ComprarAgora, 'c3', 9999),  // terceiro do tipo: fica fora
        ];

        $principais = (new Resumo(5, 2))->principais($alertas);

        $this->assertSame(['f1', 'f2', 'c2', 'm1', 'c1'], array_map(fn ($a) => $a->codigo, $principais));
    }

    public function test_totais_separados_por_natureza(): void
    {
        $alertas = [
            $this->alerta(TipoAlerta::FaltaNaGondola, 'f1', 1000),
            $this->alerta(TipoAlerta::ComprarAgora, 'c1', 500),
            $this->alerta(TipoAlerta::DinheiroParado, 'd1', 2000),
            $this->alerta(TipoAlerta::DinheiroParado, 'd2', null),
            $this->alerta(TipoAlerta::MargemCorroida, 'm1', 300),
        ];

        $this->assertSame(
            ['venda_em_risco' => 1500, 'dinheiro_parado' => 2000, 'margem' => 300],
            (new Resumo(5, 2))->totaisPorNatureza($alertas),
        );
    }
}
