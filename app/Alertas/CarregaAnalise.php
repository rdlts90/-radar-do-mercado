<?php

namespace App\Alertas;

use App\Models\Produto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Única classe de app/Alertas que lê o banco: monta os ProdutoAnalise
 * com os últimos 90 dias de vendas até a data de referência.
 */
final class CarregaAnalise
{
    public const DIAS = 90;

    /** @return list<ProdutoAnalise> */
    public function produtos(CarbonImmutable $referencia): array
    {
        $referencia = $referencia->startOfDay();
        $inicio = $referencia->subDays(self::DIAS - 1)->toDateString();
        $diasAtras = fn (string $data) => (int) round(CarbonImmutable::parse($data)->diffInDays($referencia));

        $vendas = [];
        $faturamento = [];
        $linhas = DB::table('vendas')
            ->selectRaw('codigo, data, SUM(quantidade) AS quantidade, SUM(quantidade * preco_unitario_centavos) AS faturamento')
            ->whereBetween('data', [$inicio, $referencia->toDateString()])
            ->groupBy('codigo', 'data')
            ->get();
        foreach ($linhas as $linha) {
            $vendas[$linha->codigo][$diasAtras($linha->data)] = (float) $linha->quantidade;
            $faturamento[$linha->codigo] = ($faturamento[$linha->codigo] ?? 0) + (float) $linha->faturamento;
        }

        $custos = [];
        $linhas = DB::table('historico_custos')->where('data', '<=', $referencia->toDateString())->get();
        foreach ($linhas as $linha) {
            $custos[$linha->codigo][] = [$diasAtras($linha->data), (int) $linha->custo_centavos];
        }

        return Produto::orderBy('codigo')->get()
            ->map(fn (Produto $p) => new ProdutoAnalise(
                $p->codigo, $p->nome, $p->categoria, $p->preco_centavos, $p->custo_centavos, $p->estoque,
                $vendas[$p->codigo] ?? [],
                $custos[$p->codigo] ?? [],
                (int) round($faturamento[$p->codigo] ?? 0),
            ))
            ->all();
    }
}
