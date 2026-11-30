<?php

use Behat\Behat\Context\Context;
use Behat\Hook\BeforeScenario;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\Concerns\InteractsWithContainer;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Support\Facades\Artisan;

/**
 * Base dos contextos: sobe um Laravel novo por cenário, com banco SQLite em memória
 * (nunca toca no database.sqlite de verdade) e sem precisar do Vite compilado.
 * Os contextos filhos podem usar $this->get('/') como nos testes do Laravel.
 */
abstract class ContextoLaravel implements Context
{
    use InteractsWithContainer;
    use MakesHttpRequests;

    protected Application $app;

    private const AMBIENTE = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'DB_URL' => '',
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ];

    #[BeforeScenario]
    public function subirAplicacao(): void
    {
        foreach (self::AMBIENTE as $chave => $valor) {
            putenv("{$chave}={$valor}");
            $_ENV[$chave] = $_SERVER[$chave] = $valor;
        }

        $this->app = require __DIR__.'/../../bootstrap/app.php';
        $this->app->make(Kernel::class)->bootstrap();
        $this->withoutVite();

        Artisan::call('migrate', ['--force' => true]);
    }

    /** Texto visível de uma página HTML, sem tags e com espaços normalizados. */
    protected function textoVisivel(string $html): string
    {
        $html = preg_replace('#<(script|style|textarea)\b.*?</\1>#si', ' ', $html);
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    /** Falha com mensagem curta (sem despejar a página inteira na saída). */
    protected function confere(bool $condicao, string $mensagem): void
    {
        if (! $condicao) {
            throw new RuntimeException($mensagem);
        }
    }
}
