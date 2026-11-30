<?php

namespace Tests\Feature;

use App\Apresentacao\Formata;
use App\Fontes\FonteDeDados;
use App\Fontes\Registros\ProdutoRegistro;
use App\Fontes\Registros\VendaRegistro;
use App\Importacao\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_sem_dados_mostra_aviso_amigavel(): void
    {
        $this->get('/')->assertOk()->assertSee('Ainda não há dados do mercado');
    }

    public function test_resumo_mostra_as_5_acoes_com_valor_e_natureza(): void
    {
        $this->artisan('mercado:demo');

        $this->get('/')
            ->assertOk()
            ->assertSee('Dados de demonstração')
            ->assertSee('Dados até 27/11/2026')
            ->assertSee('O que fazer esta semana')
            ->assertSeeInOrder([
                'Arroz tipo 1 5kg Campo Bom', 'R$ 1.109,03',
                'Panetone 400g', 'R$ 672,00',
                'Açúcar cristal 5kg Campo Bom',
                'Leite integral 1L Vale Verde',
                'Kit presente sabonetes',
            ])
            ->assertSee('Venda em risco')
            ->assertSee('Dinheiro parado')
            ->assertSee('Faça uma promoção, monte um combo ou negocie a troca com o fornecedor.')
            ->assertSee('Copiar resumo para WhatsApp')
            ->assertSee('não some um com o outro');
    }

    public function test_texto_do_whatsapp(): void
    {
        $this->artisan('mercado:demo');

        $this->get('/')
            ->assertSee('*Radar do Mercado — resumo de 27/11/2026*', false)
            ->assertSee('_Dados de demonstração (mercado fictício)_', false)
            ->assertSee('1. *Arroz tipo 1 5kg Campo Bom* — Comprar agora', false)
            ->assertSee('• Margem: R$ 420,66', false);
    }

    public function test_cada_lista_mostra_os_produtos_e_o_porque(): void
    {
        $this->artisan('mercado:demo');

        $this->get('/alertas/falta_na_gondola')->assertOk()
            ->assertSee('Leite integral 1L Vale Verde')
            ->assertSee('Por que estou vendo isso?')
            ->assertSee('teve venda em 28 dos 28 dias antes de parar')
            ->assertSee('o sistema diz que tem 125, mas não sai nenhum há 4 dias');

        $this->get('/alertas/dinheiro_parado')->assertOk()
            ->assertSee('Panetone 400g')
            ->assertSee('Conta: 48 × custo de R$ 14,00 = R$ 672,00.')
            ->assertSee('Não teve nenhuma venda nos últimos 89 dias.');

        $this->get('/alertas/margem_corroida')->assertOk()
            ->assertSee('Reajuste o preço de R$ 18,90 para R$ 21,13.')
            ->assertSee('O custo subiu de R$ 6,20 para R$ 7,10 e a margem caiu de 27% para 16,4%.');

        $this->get('/alertas/comprar_agora')->assertOk()
            ->assertSeeInOrder(['Curva A', 'Arroz tipo 1 5kg Campo Bom', 'Curva B', 'Fermento em pó 100g'])
            ->assertSee('o estoque acabou')
            ->assertSee('Isso é erro de cadastro: contei como zero.');
    }

    public function test_tipo_de_alerta_inexistente_da_404(): void
    {
        $this->artisan('mercado:demo');

        $this->get('/alertas/qualquer_coisa')->assertNotFound();
    }

    public function test_dados_reais_nao_mostram_aviso_de_demonstracao(): void
    {
        (new Importador)->importar(new class implements FonteDeDados
        {
            public function nome(): string
            {
                return 'csv';
            }

            public function dataReferencia(): CarbonImmutable
            {
                return CarbonImmutable::parse('2026-11-27');
            }

            public function produtos(): iterable
            {
                return [new ProdutoRegistro('1', 'Arroz', 'Mercearia', 2690, 2000, 50)];
            }

            public function vendas(): iterable
            {
                return [new VendaRegistro('2026-11-27', '1', 1, 2690)];
            }

            public function historicoCustos(): iterable
            {
                return [];
            }
        });

        $this->get('/')->assertOk()->assertDontSee('Dados de demonstração')->assertSee('Nenhum alerta agora');
    }

    public function test_formatacao_brasileira(): void
    {
        $this->assertSame('R$ 1.109,03', Formata::reais(110903));
        $this->assertSame('—', Formata::reais(null));
        $this->assertSame('2,5', Formata::numero(2.5));
        $this->assertSame('101', Formata::numero(101.0));
        $this->assertSame('10,6%', Formata::percentual(0.10582));
        $this->assertSame('1 dia', Formata::dias(1));
        $this->assertSame('menos de 1 dia', Formata::dias(0.4));
        $this->assertSame('30 dias', Formata::dias(30));
    }
}
