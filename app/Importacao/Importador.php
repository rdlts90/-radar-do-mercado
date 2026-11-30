<?php

namespace App\Importacao;

use App\Fontes\FonteDeDados;
use App\Models\Importacao;
use Illuminate\Support\Facades\DB;

/**
 * Copia os dados de uma FonteDeDados para o banco local (SQLite) deste sistema.
 * Cada importação substitui a anterior por inteiro. Tudo numa transação:
 * se algo falhar, os dados antigos ficam como estavam.
 */
class Importador
{
    private const LOTE = 500;

    public function importar(FonteDeDados $fonte): Importacao
    {
        return DB::transaction(function () use ($fonte) {
            DB::table('vendas')->delete();
            DB::table('historico_custos')->delete();
            DB::table('produtos')->delete();

            $agora = now();

            $produtos = $this->inserir('produtos', $fonte->produtos(), fn ($p) => [
                'codigo' => $p->codigo,
                'nome' => $p->nome,
                'categoria' => $p->categoria,
                'preco_centavos' => $p->precoCentavos,
                'custo_centavos' => $p->custoCentavos,
                'estoque' => $p->estoque,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);

            $vendas = $this->inserir('vendas', $fonte->vendas(), fn ($v) => [
                'data' => $v->data,
                'codigo' => $v->codigo,
                'quantidade' => $v->quantidade,
                'preco_unitario_centavos' => $v->precoUnitarioCentavos,
            ]);

            $custos = $this->inserir('historico_custos', $fonte->historicoCustos(), fn ($c) => [
                'data' => $c->data,
                'codigo' => $c->codigo,
                'custo_centavos' => $c->custoCentavos,
            ]);

            return Importacao::create([
                'fonte' => $fonte->nome(),
                'data_referencia' => $fonte->dataReferencia()->toDateString(),
                'produtos' => $produtos,
                'vendas' => $vendas,
                'custos' => $custos,
            ]);
        });
    }

    /** Insere em lotes e devolve quantas linhas entraram. */
    private function inserir(string $tabela, iterable $registros, callable $paraLinha): int
    {
        $total = 0;
        $lote = [];

        foreach ($registros as $registro) {
            $lote[] = $paraLinha($registro);
            if (count($lote) === self::LOTE) {
                DB::table($tabela)->insert($lote);
                $total += count($lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            DB::table($tabela)->insert($lote);
            $total += count($lote);
        }

        return $total;
    }
}
