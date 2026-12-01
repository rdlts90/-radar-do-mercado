<?php

namespace App\Resultados;

use App\Alertas\Natureza;
use App\Alertas\TipoAlerta;
use Carbon\CarbonImmutable;

/**
 * Compara as fotos dos alertas com o que aconteceu depois. Classe pura: não lê o banco.
 *
 * Para cada produto e tipo de alerta, percorre as fotos em ordem de data. Depois de cada foto,
 * procura a prova de que o dono agiu (até a foto seguinte ou até hoje):
 * - Falta na gôndola e Dinheiro parado: alguma venda.
 * - Comprar agora: venda a partir do dia em que o estoque da foto acabaria.
 * - Margem corroída: venda por um preço maior que o da foto.
 * Com prova: "Resolvido", e conta o ganho por até janelaDias a partir do dia da prova.
 * Sem prova e sem foto seguinte: "Saiu sem prova" (ou continua aberto, se está na foto de hoje).
 * Sem prova com foto seguinte: é o mesmo alerta que continuou.
 */
final class CalculaResultados
{
    public function __construct(
        private readonly int $periodoDias,
        private readonly int $janelaDias,
    ) {}

    /**
     * @param  list<array{data: CarbonImmutable, tipo: TipoAlerta, codigo: string, produto: string, dados: array<string, mixed>}>  $fotos
     * @param  array<string, list<array{data: string, quantidade: float, preco: int}>>  $vendas  codigo => vendas em ordem de data (Y-m-d)
     * @param  array<string, array{nome: string, estoque: float}>  $produtos  codigo => situação atual
     */
    public function calcular(CarbonImmutable $hoje, array $fotos, array $vendas, array $produtos): Resultados
    {
        $hoje = $hoje->startOfDay();
        $inicio = $hoje->subDays($this->periodoDias);

        $grupos = [];
        foreach ($fotos as $foto) {
            // Risco de vencimento ainda não tem regra de prova: fica fora dos resultados.
            if ($foto['tipo'] !== TipoAlerta::RiscoDeVencimento && $foto['data']->betweenIncluded($inicio, $hoje)) {
                $grupos[$foto['tipo']->value.'|'.$foto['codigo']][] = $foto;
            }
        }

        $itens = [];
        $abertos = 0;
        foreach ($grupos as $grupo) {
            usort($grupo, fn ($a, $b) => $a['data'] <=> $b['data']);
            $continuando = false;

            foreach ($grupo as $i => $foto) {
                if ($foto['data']->equalTo($hoje)) {
                    $abertos += $continuando ? 1 : 0;
                    break;
                }

                $seguinte = $grupo[$i + 1]['data'] ?? null;
                $limite = $seguinte?->subDay() ?? $hoje;
                $vendasDoProduto = $vendas[$foto['codigo']] ?? [];
                $produto = $produtos[$foto['codigo']] ?? ['nome' => $foto['produto'], 'estoque' => 0.0];

                $resultado = $this->resolvido($foto, $vendasDoProduto, $produto, $limite, $hoje);
                if ($resultado !== null) {
                    $itens[] = $resultado;
                    $continuando = false;
                } elseif ($seguinte === null) {
                    $itens[] = $this->semProva($foto, $produto);
                } else {
                    $continuando = true;
                }
            }
        }

        usort($itens, fn (Resultado $a, Resultado $b) => [! $a->resolvido(), -($a->valorCentavos ?? 0), $a->produto]
            <=> [! $b->resolvido(), -($b->valorCentavos ?? 0), $b->produto]);

        $totais = array_fill_keys(array_map(fn ($n) => $n->value, Natureza::cases()), 0);
        foreach ($itens as $item) {
            $totais[$item->natureza()->value] += $item->valorCentavos ?? 0;
        }

        return new Resultados($itens, $abertos, $totais);
    }

    /** Procura a prova depois da foto (até $limite) e soma o ganho. Null se não há prova. */
    private function resolvido(array $foto, array $vendas, array $produto, CarbonImmutable $limite, CarbonImmutable $hoje): ?Resultado
    {
        $tipo = $foto['tipo'];
        $dados = $foto['dados'];
        $aPartirDe = $foto['data']->addDay();

        if ($tipo === TipoAlerta::ComprarAgora) {
            $acabaria = $foto['data']->addDays((int) floor($dados['cobertura_dias'] ?? 0));
            $aPartirDe = $acabaria->max($aPartirDe);
        }

        $precoAntes = (int) ($dados['preco_centavos'] ?? 0);
        $conta = fn (array $venda) => $tipo !== TipoAlerta::MargemCorroida || $venda['preco'] > $precoAntes;

        $prova = null;
        foreach ($vendas as $venda) {
            if ($venda['data'] >= $aPartirDe->toDateString() && $venda['data'] <= $limite->toDateString() && $conta($venda)) {
                $prova = $venda;
                break;
            }
        }
        if ($prova === null) {
            return null;
        }

        $de = CarbonImmutable::parse($prova['data']);
        $fimDaJanela = $de->addDays($this->janelaDias - 1);
        $ate = $fimDaJanela->min($limite);

        $quantidade = 0.0;
        $valor = 0.0;
        foreach ($vendas as $venda) {
            if ($venda['data'] >= $de->toDateString() && $venda['data'] <= $ate->toDateString() && $conta($venda)) {
                $quantidade += $venda['quantidade'];
                $valor += $venda['quantidade'] * ($tipo === TipoAlerta::MargemCorroida ? $venda['preco'] - $precoAntes : $venda['preco']);
            }
        }
        $valor = (int) round($valor);

        return new Resultado($tipo, $foto['codigo'], $produto['nome'], Resultado::RESOLVIDO, $valor, [
            'data_foto' => $foto['data'],
            'resolvido_em' => $de,
            'ate' => $ate,
            'limitado' => $fimDaJanela->lessThan($limite),
            'quantidade' => $quantidade,
            'por_unidade' => (int) round($valor / $quantidade),
            'acabaria_em' => $aPartirDe,
            'preco_antes' => $precoAntes,
            'preco_depois' => $prova['preco'],
            'estoque' => $produto['estoque'],
        ]);
    }

    private function semProva(array $foto, array $produto): Resultado
    {
        $dados = $foto['dados'];

        return new Resultado($foto['tipo'], $foto['codigo'], $produto['nome'], Resultado::SEM_PROVA, null, [
            'data_foto' => $foto['data'],
            'acabaria_em' => $foto['data']->addDays((int) floor($dados['cobertura_dias'] ?? 0)),
            'estoque_antes' => (float) ($dados['estoque'] ?? 0),
            'estoque' => $produto['estoque'],
        ]);
    }
}
