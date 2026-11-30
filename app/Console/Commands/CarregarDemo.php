<?php

namespace App\Console\Commands;

use App\Fontes\FonteFicticia;
use App\Importacao\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class CarregarDemo extends Command
{
    protected $signature = 'mercado:demo';

    protected $description = 'Apaga os dados atuais e carrega o mercado fictício de demonstração';

    public function handle(Importador $importador): int
    {
        $fonte = new FonteFicticia(
            (int) config('mercado.demo.semente'),
            CarbonImmutable::parse(config('mercado.demo.data_referencia')),
        );

        $importacao = $importador->importar($fonte);
        $inicio = $importacao->data_referencia->subDays(FonteFicticia::DIAS - 1);

        $this->info('Dados de demonstração carregados (mercado fictício).');
        $this->table(['Item', 'Quantidade'], [
            ['Produtos', $importacao->produtos],
            ['Linhas de venda', $importacao->vendas],
            ['Registros de custo', $importacao->custos],
            ['Período', $inicio->format('d/m/Y').' a '.$importacao->data_referencia->format('d/m/Y')],
            ['Casos plantados', count(FonteFicticia::CASOS)],
        ]);

        return self::SUCCESS;
    }
}
