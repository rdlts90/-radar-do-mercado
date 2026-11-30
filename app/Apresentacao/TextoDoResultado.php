<?php

namespace App\Apresentacao;

use App\Alertas\Natureza;
use App\Resultados\Resultado;
use App\Resultados\Resultados;

/** Frases da tela de resultados, a partir de lang/pt_BR/resultados.php. */
final class TextoDoResultado
{
    public function situacao(Resultado $r): string
    {
        return __('resultados.situacao.'.$r->situacao);
    }

    public function legenda(Resultado $r): string
    {
        return __('resultados.legenda.'.$r->tipo->value);
    }

    /** @return list<string> */
    public function explicacao(Resultado $r): array
    {
        $d = $r->dados;

        if (! $r->resolvido()) {
            return [__('resultados.sem_prova.'.$r->tipo->value, [
                'acabaria' => $d['acabaria_em']->format('d/m/Y'),
                'antes' => Formata::numero($d['estoque_antes']),
                'agora' => Formata::numero($d['estoque']),
            ])];
        }

        $linhas = [__('resultados.conta.'.$r->tipo->value, [
            'data' => $d['resolvido_em']->format('d/m/Y'),
            'foto' => $d['data_foto']->format('d/m/Y'),
            'acabaria' => $d['acabaria_em']->format('d/m/Y'),
            'quantidade' => Formata::numero($d['quantidade']),
            'preco' => Formata::reais($d['por_unidade']),
            'valor' => Formata::reais($r->valorCentavos),
            'estoque' => Formata::numero($d['estoque']),
            'antes' => Formata::reais($d['preco_antes']),
            'depois' => Formata::reais($d['preco_depois']),
        ])];

        if ($d['limitado']) {
            $linhas[] = __('resultados.conta.limitado', [
                'dias' => config('mercado.resultados.janela_ganho_dias'),
                'de' => $d['resolvido_em']->format('d/m/Y'),
                'ate' => $d['ate']->format('d/m/Y'),
            ]);
        }

        return $linhas;
    }

    public function total(Natureza $natureza): string
    {
        return __('resultados.totais.'.$natureza->value);
    }

    public function abertos(int $quantos): string
    {
        return trans_choice('resultados.abertos', $quantos, ['n' => $quantos]);
    }

    /** Linha do resumo com o que já voltou (só as naturezas com valor). */
    public function linhaDoResumo(Resultados $resultados): string
    {
        $partes = [];
        foreach (Natureza::cases() as $natureza) {
            if ($resultados->totais[$natureza->value] > 0) {
                $partes[] = __('resultados.resumo_partes.'.$natureza->value, ['valor' => Formata::reais($resultados->totais[$natureza->value])]);
            }
        }

        $ultima = array_pop($partes);
        $texto = $partes === [] ? $ultima : implode(', ', $partes).' e '.$ultima;

        return __('resultados.resumo', ['dias' => config('mercado.resultados.periodo_dias'), 'partes' => $texto]);
    }
}
