<?php

namespace Tests\Feature;

use App\Fontes\FonteDeDados;
use App\Fontes\FonteFicticia;
use App\Fontes\Registros\CustoRegistro;
use App\Fontes\Registros\ProdutoRegistro;
use App\Fontes\Registros\VendaRegistro;
use App\Importacao\Importador;
use App\Models\HistoricoCusto;
use App\Models\Importacao;
use App\Models\Produto;
use App\Models\Venda;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportadorTest extends TestCase
{
    use RefreshDatabase;

    /** Uma fonte mínima qualquer: prova que o importador não depende de um ERP específico. */
    private function fontePequena(): FonteDeDados
    {
        return new class implements FonteDeDados
        {
            public function nome(): string
            {
                return 'teste';
            }

            public function dataReferencia(): CarbonImmutable
            {
                return CarbonImmutable::parse('2026-01-31');
            }

            public function produtos(): iterable
            {
                yield new ProdutoRegistro('1', 'Arroz 5kg', 'Mercearia', 2690, 2000, 10);
                yield new ProdutoRegistro('2', 'Banana kg', 'Hortifrúti', 599, null, -1.5);
            }

            public function vendas(): iterable
            {
                yield new VendaRegistro('2026-01-31', '1', 2, 2690);
                yield new VendaRegistro('2026-01-31', '2', 0.750, 599);
            }

            public function historicoCustos(): iterable
            {
                yield new CustoRegistro('2026-01-01', '1', 2000);
            }
        };
    }

    public function test_importa_qualquer_fonte_de_dados(): void
    {
        $importacao = (new Importador)->importar($this->fontePequena());

        $this->assertSame('teste', $importacao->fonte);
        $this->assertSame('2026-01-31', $importacao->data_referencia->toDateString());
        $this->assertSame([2, 2, 1], [$importacao->produtos, $importacao->vendas, $importacao->custos]);

        $banana = Produto::where('codigo', '2')->first();
        $this->assertNull($banana->custo_centavos);
        $this->assertSame(-1.5, $banana->estoque);
        $this->assertSame(0.75, Venda::where('codigo', '2')->value('quantidade') + 0.0);
    }

    public function test_importar_de_novo_substitui_os_dados_sem_duplicar(): void
    {
        $importador = new Importador;
        $importador->importar($this->fontePequena());
        $importador->importar($this->fontePequena());

        $this->assertSame(2, Produto::count());
        $this->assertSame(2, Venda::count());
        $this->assertSame(1, HistoricoCusto::count());
        $this->assertSame(2, Importacao::count()); // o registro de cargas guarda as duas
    }

    public function test_importa_o_mercado_ficticio_inteiro(): void
    {
        $fonte = new FonteFicticia(20261127, CarbonImmutable::parse('2026-11-27'));

        $importacao = (new Importador)->importar($fonte);

        $this->assertTrue($importacao->ehDemonstracao());
        $this->assertSame(count($fonte->produtos()), Produto::count());
        $this->assertSame(count($fonte->vendas()), Venda::count());
        $this->assertSame(count($fonte->historicoCustos()), HistoricoCusto::count());
    }

    public function test_comando_carrega_a_demonstracao(): void
    {
        $this->artisan('mercado:demo')
            ->expectsOutputToContain('Dados de demonstração carregados')
            ->assertSuccessful();

        $this->assertSame('ficticia', Importacao::latest('id')->value('fonte'));
        $this->assertGreaterThan(10000, Venda::count());
    }
}
