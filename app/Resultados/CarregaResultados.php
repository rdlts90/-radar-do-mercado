<?php

namespace App\Resultados;

use App\Alertas\TipoAlerta;
use App\Models\Importacao;
use App\Models\Produto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Lê do banco as fotos, as vendas e os produtos e entrega para CalculaResultados. */
final class CarregaResultados
{
    /** Só há o que comparar depois de uma importação anterior a hoje. */
    public function temHistorico(CarbonImmutable $hoje): bool
    {
        return Importacao::where('data_referencia', '<', $hoje->toDateString())->exists();
    }

    public function resultados(CarbonImmutable $hoje): Resultados
    {
        $periodo = (int) config('mercado.resultados.periodo_dias');
        $inicio = $hoje->subDays($periodo)->toDateString();

        $fotos = DB::table('fotos_alertas')
            ->whereBetween('data', [$inicio, $hoje->toDateString()])
            ->get()
            ->map(fn ($f) => [
                'data' => CarbonImmutable::parse($f->data)->startOfDay(),
                'tipo' => TipoAlerta::from($f->tipo),
                'codigo' => $f->codigo,
                'produto' => $f->produto,
                'dados' => json_decode($f->dados, true),
            ])
            ->all();

        $vendas = [];
        $linhas = DB::table('vendas')
            ->selectRaw('codigo, data, preco_unitario_centavos AS preco, SUM(quantidade) AS quantidade')
            ->whereBetween('data', [$inicio, $hoje->toDateString()])
            ->whereIn('codigo', array_unique(array_column($fotos, 'codigo')))
            ->groupBy('codigo', 'data', 'preco_unitario_centavos')
            ->orderBy('data')
            ->get();
        foreach ($linhas as $linha) {
            $vendas[$linha->codigo][] = ['data' => $linha->data, 'quantidade' => (float) $linha->quantidade, 'preco' => (int) $linha->preco];
        }

        $produtos = Produto::whereIn('codigo', array_unique(array_column($fotos, 'codigo')))
            ->get()
            ->mapWithKeys(fn (Produto $p) => [$p->codigo => ['nome' => $p->nome, 'estoque' => (float) $p->estoque]])
            ->all();

        return (new CalculaResultados($periodo, (int) config('mercado.resultados.janela_ganho_dias')))
            ->calcular($hoje, $fotos, $vendas, $produtos);
    }
}
