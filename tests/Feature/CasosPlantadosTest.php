<?php

namespace Tests\Feature;

use App\Alertas\Alerta;
use App\Alertas\CarregaAnalise;
use App\Alertas\MotorDeAlertas;
use App\Alertas\Resumo;
use App\Alertas\TipoAlerta;
use App\Fontes\FonteFicticia;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Carrega o mercado fictício e confere que cada alerta pega exatamente os casos plantados.
 */
class CasosPlantadosTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<Alerta> */
    private array $alertas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('mercado:demo')->assertSuccessful();

        $produtos = (new CarregaAnalise)->produtos(CarbonImmutable::parse(config('mercado.demo.data_referencia')));
        $this->alertas = (new MotorDeAlertas(config('mercado.alertas')))->avaliar($produtos);
    }

    /** @return list<string> códigos com alerta do tipo, na ordem de prioridade */
    private function codigos(TipoAlerta $tipo): array
    {
        return array_values(array_map(
            fn (Alerta $a) => $a->codigo,
            array_filter($this->alertas, fn (Alerta $a) => $a->tipo === $tipo),
        ));
    }

    private function alerta(TipoAlerta $tipo, string $caso): Alerta
    {
        foreach ($this->alertas as $alerta) {
            if ($alerta->tipo === $tipo && $alerta->codigo === FonteFicticia::CASOS[$caso]) {
                return $alerta;
            }
        }
        $this->fail("Sem alerta {$tipo->value} para {$caso}");
    }

    private function casos(string ...$casos): array
    {
        $codigos = array_map(fn ($c) => FonteFicticia::CASOS[$c], $casos);
        sort($codigos);

        return $codigos;
    }

    private function ordenado(array $codigos): array
    {
        sort($codigos);

        return $codigos;
    }

    public function test_falta_na_gondola_pega_so_os_casos_plantados(): void
    {
        $this->assertSame(
            $this->casos('falta_leite', 'falta_pao_forma'),
            $this->ordenado($this->codigos(TipoAlerta::FaltaNaGondola)),
        );
        $this->assertSame(4, $this->alerta(TipoAlerta::FaltaNaGondola, 'falta_leite')->dados['dias_sem_venda']);
    }

    public function test_dinheiro_parado_pega_so_os_casos_plantados(): void
    {
        $this->assertSame(
            $this->casos('parado_panetone', 'parado_kit_presente'),
            $this->ordenado($this->codigos(TipoAlerta::DinheiroParado)),
        );
        $this->assertSame(48 * 1400, $this->alerta(TipoAlerta::DinheiroParado, 'parado_panetone')->valorCentavos);
        $this->assertSame(12 * 2200, $this->alerta(TipoAlerta::DinheiroParado, 'parado_kit_presente')->valorCentavos);
    }

    public function test_margem_corroida_pega_so_os_casos_plantados(): void
    {
        $this->assertSame(
            $this->casos('margem_baixa_cafe', 'margem_queda_oleo'),
            $this->ordenado($this->codigos(TipoAlerta::MargemCorroida)),
        );

        $cafe = $this->alerta(TipoAlerta::MargemCorroida, 'margem_baixa_cafe');
        $this->assertSame('abaixo_da_minima', $cafe->dados['motivo']);
        $this->assertSame(2113, $cafe->dados['preco_sugerido_centavos']);

        $oleo = $this->alerta(TipoAlerta::MargemCorroida, 'margem_queda_oleo');
        $this->assertSame('queda', $oleo->dados['motivo']);
        $this->assertSame(620, $oleo->dados['custo_anterior_centavos']);
        $this->assertSame(973, $oleo->dados['preco_sugerido_centavos']); // volta aos 27% de antes
    }

    public function test_comprar_agora_pega_so_os_casos_plantados_com_curva_a_primeiro(): void
    {
        $codigos = $this->codigos(TipoAlerta::ComprarAgora);

        $this->assertSame(
            $this->casos('comprar_arroz', 'comprar_fermento', 'comprar_acucar_zerado', 'estoque_negativo'),
            $this->ordenado($codigos),
        );

        $this->assertSame('A', $this->alerta(TipoAlerta::ComprarAgora, 'comprar_arroz')->dados['curva']);
        $curvas = array_values(array_map(
            fn (Alerta $a) => $a->dados['curva'],
            array_filter($this->alertas, fn (Alerta $a) => $a->tipo === TipoAlerta::ComprarAgora),
        ));
        $ordenadas = $curvas;
        sort($ordenadas);
        $this->assertSame($ordenadas, $curvas, 'Comprar agora deve vir ordenado pela curva ABC');

        $this->assertTrue($this->alerta(TipoAlerta::ComprarAgora, 'estoque_negativo')->dados['estoque_negativo']);
    }

    public function test_resumo_tem_5_acoes_com_no_maximo_2_por_tipo(): void
    {
        $principais = (new Resumo(5, 2))->principais($this->alertas);

        $this->assertCount(5, $principais);
        foreach (array_count_values(array_map(fn ($a) => $a->tipo->value, $principais)) as $quantidade) {
            $this->assertLessThanOrEqual(2, $quantidade);
        }
    }
}
