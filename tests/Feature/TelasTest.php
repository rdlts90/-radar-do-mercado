<?php

namespace Tests\Feature;

use App\Apresentacao\Formata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Só o que é técnico. O que o dono vê nas telas está nos cenários em features/.
 */
class TelasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tipo_de_alerta_inexistente_da_404(): void
    {
        $this->artisan('mercado:demo');

        $this->get('/alertas/qualquer_coisa')->assertNotFound();
    }

    public function test_calculo_fica_guardado_ate_a_proxima_importacao(): void
    {
        // Cache em arquivo, como na hospedagem: grava e lê de volta (serializa) de verdade.
        config(['cache.default' => 'file']);
        Cache::flush();

        $this->artisan('mercado:demo');
        $this->get('/')->assertSee('Arroz tipo 1 5kg Campo Bom');
        foreach (['/', '/resultados', '/alertas/comprar_agora'] as $tela) {
            $this->get($tela)->assertOk();
        }

        // Sem recalcular: a tela continua igual mesmo se os dados do banco sumirem.
        DB::table('produtos')->delete();
        $this->get('/')->assertSee('Arroz tipo 1 5kg Campo Bom');

        // Importação nova: recalcula (aqui, sem nenhum produto).
        $this->artisan('mercado:demo');
        DB::table('produtos')->delete();
        $this->get('/')->assertSee('Nenhum alerta agora');

        Cache::flush();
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
