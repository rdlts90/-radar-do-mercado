<?php

namespace App\Console\Commands;

use App\Alertas\TipoAlerta;
use App\Fontes\FonteFicticia;
use App\Importacao\Importador;
use App\Models\Importacao;
use App\Models\Produto;
use App\Resultados\FotoDosAlertas;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CarregarDemo extends Command
{
    protected $signature = 'mercado:demo';

    protected $description = 'Apaga os dados atuais e carrega o mercado fictício de demonstração';

    public function handle(Importador $importador, FotoDosAlertas $foto): int
    {
        $referencia = CarbonImmutable::parse(config('mercado.demo.data_referencia'));
        $fonte = new FonteFicticia((int) config('mercado.demo.semente'), $referencia);

        // Histórico: uma importação anterior (FonteFicticia::DIAS_FOTO_ANTERIOR dias antes) com a sua foto dos alertas.
        DB::table('fotos_alertas')->delete();
        Importacao::query()->delete();
        $anterior = $referencia->subDays(FonteFicticia::DIAS_FOTO_ANTERIOR);
        Importacao::create(['fonte' => 'ficticia', 'data_referencia' => $anterior->toDateString(), 'produtos' => 0, 'vendas' => 0, 'custos' => 0]);

        $importacao = $importador->importar($fonte);
        $this->fotoAnterior($foto, $anterior);
        $inicio = $importacao->data_referencia->subDays(FonteFicticia::DIAS - 1);

        $this->info('Dados de demonstração carregados (mercado fictício).');
        $this->table(['Item', 'Quantidade'], [
            ['Produtos', $importacao->produtos],
            ['Linhas de venda', $importacao->vendas],
            ['Registros de custo', $importacao->custos],
            ['Período', $inicio->format('d/m/Y').' a '.$importacao->data_referencia->format('d/m/Y')],
            ['Casos plantados', count(FonteFicticia::CASOS)],
            ['Importação anterior', $anterior->format('d/m/Y')],
        ]);

        return self::SUCCESS;
    }

    /** Os casos de FOTO_ANTERIOR e os 2 produtos comuns que mais faturam (falta e compra resolvidas). */
    private function fotoAnterior(FotoDosAlertas $foto, CarbonImmutable $data): void
    {
        $nomes = Produto::pluck('nome', 'codigo');

        foreach (FonteFicticia::FOTO_ANTERIOR as [$caso, $tipo, $dados]) {
            $codigo = FonteFicticia::CASOS[$caso];
            $foto->gravar($data, TipoAlerta::from($tipo), $codigo, $nomes[$codigo], null, $dados);
        }

        $maisVendidos = DB::table('vendas')
            ->whereNotIn('codigo', array_values(FonteFicticia::CASOS))
            ->whereIn('codigo', $nomes->keys())
            ->where('data', '<=', $data->toDateString())
            ->groupBy('codigo')
            ->orderByRaw('SUM(quantidade * preco_unitario_centavos) DESC')
            ->limit(2)
            ->pluck('codigo');

        $foto->gravar($data, TipoAlerta::FaltaNaGondola, $maisVendidos[0], $nomes[$maisVendidos[0]], null, []);
        $foto->gravar($data, TipoAlerta::ComprarAgora, $maisVendidos[1], $nomes[$maisVendidos[1]], null, ['cobertura_dias' => 2]);
    }
}
