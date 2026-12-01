<?php

namespace App\Apresentacao;

use App\Alertas\Alerta;
use App\Alertas\Natureza;
use App\Alertas\TipoAlerta;
use Carbon\CarbonInterface;

/**
 * Transforma os números de um Alerta nas frases para o dono,
 * usando os modelos fixos de lang/pt_BR/alertas.php.
 */
final class TextoDoAlerta
{
    /** O que fazer, em uma frase. */
    public function acao(Alerta $a): string
    {
        $d = $a->dados;

        return match ($a->tipo) {
            TipoAlerta::FaltaNaGondola => __('alertas.falta_na_gondola.acao', [
                'estoque' => Formata::numero($d['estoque']),
                'dias' => Formata::dias($d['dias_sem_venda']),
            ]),
            TipoAlerta::DinheiroParado => __($a->valorCentavos === null
                ? 'alertas.dinheiro_parado.acao_sem_custo'
                : 'alertas.dinheiro_parado.acao'),
            TipoAlerta::RiscoDeVencimento => __('alertas.risco_de_vencimento.acao', [
                'excedente' => Formata::numero(round($d['excedente'])),
            ]),
            TipoAlerta::MargemCorroida => __('alertas.margem_corroida.acao', [
                'preco' => Formata::reais($d['preco_centavos']),
                'sugerido' => Formata::reais($d['preco_sugerido_centavos']),
            ]),
            TipoAlerta::ComprarAgora => trim(__($d['cobertura_dias'] > 0 ? 'alertas.comprar_agora.acao' : 'alertas.comprar_agora.acao_zerado', [
                'quantidade' => Formata::numero($d['quantidade_sugerida']),
                'cobertura' => Formata::dias($d['cobertura_dias']),
            ]).' '.($d['custo_compra_centavos'] === null ? '' : __('alertas.comprar_agora.custo_compra', [
                'custo' => Formata::reais($d['custo_compra_centavos']),
            ]))),
        };
    }

    /** O que o valor em R$ significa (fica embaixo do número). */
    public function legenda(Alerta $a): string
    {
        $d = $a->dados;

        return match ($a->tipo) {
            TipoAlerta::FaltaNaGondola => __('alertas.falta_na_gondola.legenda', ['dias' => Formata::dias($d['dias_sem_venda'])]),
            TipoAlerta::DinheiroParado => __($a->valorCentavos === null
                ? 'alertas.dinheiro_parado.legenda_sem_custo'
                : 'alertas.dinheiro_parado.legenda'),
            TipoAlerta::RiscoDeVencimento => __($a->valorCentavos === null
                ? 'alertas.risco_de_vencimento.legenda_sem_custo'
                : 'alertas.risco_de_vencimento.legenda'),
            TipoAlerta::MargemCorroida => __('alertas.margem_corroida.legenda', ['dias' => Formata::dias($d['dias_periodo'])]),
            TipoAlerta::ComprarAgora => __('alertas.comprar_agora.legenda', ['dias' => Formata::dias($d['cobertura_minima_dias'])]),
        };
    }

    /**
     * "Por que estou vendo isso?": os números que levaram ao alerta.
     *
     * @return list<string>
     */
    public function porque(Alerta $a): array
    {
        $d = $a->dados;
        $valor = Formata::reais($a->valorCentavos);

        return match ($a->tipo) {
            TipoAlerta::FaltaNaGondola => [
                __('alertas.falta_na_gondola.porque.frequencia', ['com_venda' => $d['dias_com_venda'], 'janela' => $d['janela_dias']]),
                __('alertas.falta_na_gondola.porque.media', ['media' => Formata::numero($d['media_diaria']), 'preco' => Formata::reais($d['preco_centavos'])]),
                __('alertas.falta_na_gondola.porque.parado', ['dias' => Formata::dias($d['dias_sem_venda']), 'estoque' => Formata::numero($d['estoque'])]),
                __('alertas.falta_na_gondola.porque.conta', [
                    'media' => Formata::numero($d['media_diaria']), 'preco' => Formata::reais($d['preco_centavos']),
                    'dias' => Formata::dias($d['dias_sem_venda']), 'valor' => $valor,
                ]),
            ],

            TipoAlerta::DinheiroParado => [
                __($d['nunca_vendeu'] ? 'alertas.dinheiro_parado.porque.nunca_vendeu' : 'alertas.dinheiro_parado.porque.ultima_venda',
                    ['dias' => Formata::dias($d['dias_sem_venda'])]),
                __('alertas.dinheiro_parado.porque.estoque', ['estoque' => Formata::numero($d['estoque'])]),
                $d['custo_centavos'] === null
                    ? __('alertas.dinheiro_parado.porque.sem_custo')
                    : __('alertas.dinheiro_parado.porque.conta', [
                        'estoque' => Formata::numero($d['estoque']), 'custo' => Formata::reais($d['custo_centavos']), 'valor' => $valor,
                    ]),
            ],

            TipoAlerta::RiscoDeVencimento => [
                __('alertas.risco_de_vencimento.porque.media', ['media' => Formata::numero($d['media_diaria']), 'dias' => Formata::dias($d['dias_media'])]),
                __('alertas.risco_de_vencimento.porque.estoque', [
                    'estoque' => Formata::numero($d['estoque']), 'cobertura' => Formata::dias($d['cobertura_dias']),
                    'categoria' => $d['categoria'], 'validade' => Formata::dias($d['validade_dias']),
                ]),
                $d['custo_centavos'] === null
                    ? __('alertas.risco_de_vencimento.porque.sem_custo', ['excedente' => Formata::numero($d['excedente'])])
                    : __('alertas.risco_de_vencimento.porque.conta', [
                        'estoque' => Formata::numero($d['estoque']), 'media' => Formata::numero($d['media_diaria']),
                        'validade_numero' => $d['validade_dias'], 'excedente' => Formata::numero($d['excedente']),
                        'custo' => Formata::reais($d['custo_centavos']), 'valor' => $valor,
                    ]),
                __('alertas.risco_de_vencimento.porque.estimativa'),
            ],

            TipoAlerta::MargemCorroida => array_values(array_filter([
                $d['margem'] < 0
                    ? __('alertas.margem_corroida.porque.prejuizo', ['custo' => Formata::reais($d['custo_centavos']), 'preco' => Formata::reais($d['preco_centavos'])])
                    : __('alertas.margem_corroida.porque.abaixo', [
                        'custo' => Formata::reais($d['custo_centavos']), 'preco' => Formata::reais($d['preco_centavos']),
                        'margem' => Formata::percentual($d['margem']), 'minima' => Formata::percentual($d['margem_minima']),
                    ]),
                $d['motivo'] === 'queda' ? __('alertas.margem_corroida.porque.queda', [
                    'anterior' => Formata::reais($d['custo_anterior_centavos']), 'custo' => Formata::reais($d['custo_centavos']),
                    'antes' => Formata::percentual($d['margem_antes']), 'margem' => Formata::percentual($d['margem']),
                ]) : null,
                __('alertas.margem_corroida.porque.sugerido', [
                    'sugerido' => Formata::reais($d['preco_sugerido_centavos']), 'alvo' => Formata::percentual($d['margem_alvo']),
                ]),
                __('alertas.margem_corroida.porque.conta', [
                    'quantidade' => Formata::numero($d['quantidade_periodo']), 'dias' => Formata::dias($d['dias_periodo']),
                    'sugerido' => Formata::reais($d['preco_sugerido_centavos']), 'preco' => Formata::reais($d['preco_centavos']),
                    'valor' => $valor,
                ]),
            ])),

            TipoAlerta::ComprarAgora => array_values(array_filter([
                __('alertas.comprar_agora.porque.media', ['media' => Formata::numero($d['media_diaria']), 'dias' => Formata::dias($d['dias_media'])]),
                match (true) {
                    $d['estoque_negativo'] => __('alertas.comprar_agora.porque.negativo', ['estoque' => Formata::numero($d['estoque'])]),
                    $d['estoque'] == 0 => __('alertas.comprar_agora.porque.zerado'),
                    default => __('alertas.comprar_agora.porque.estoque', [
                        'estoque' => Formata::numero($d['estoque']), 'cobertura' => Formata::dias($d['cobertura_dias']),
                    ]),
                },
                __('alertas.comprar_agora.porque.sugestao', [
                    'alvo' => Formata::dias($d['cobertura_alvo_dias']),
                    'total' => Formata::numero(ceil(round($d['cobertura_alvo_dias'] * $d['media_diaria'], 6))),
                    'quantidade' => Formata::numero($d['quantidade_sugerida']),
                ]),
                $d['curva'] === null ? null : __('alertas.comprar_agora.porque.curva', [
                    'curva' => $d['curva'], 'explicacao' => __('alertas.comprar_agora.curvas.'.$d['curva']),
                ]),
                __('alertas.comprar_agora.porque.conta', [
                    'media' => Formata::numero($d['media_diaria']), 'preco' => Formata::reais($d['preco_centavos']),
                    'faltam' => Formata::dias($d['cobertura_minima_dias'] - $d['cobertura_dias']),
                    'minima' => Formata::dias($d['cobertura_minima_dias']), 'valor' => $valor,
                ]),
            ])),
        };
    }

    /** O que a lista de um tipo mostra, com os limites da configuração. */
    public function descricao(TipoAlerta $tipo): string
    {
        $c = config('mercado.alertas');

        return match ($tipo) {
            TipoAlerta::FaltaNaGondola => __('alertas.falta_na_gondola.descricao', ['dias_minimo' => $c['falta_na_gondola']['dias_sem_venda']]),
            TipoAlerta::DinheiroParado => __('alertas.dinheiro_parado.descricao', ['dias_minimo' => $c['dinheiro_parado']['dias_sem_venda']]),
            TipoAlerta::RiscoDeVencimento => __('alertas.risco_de_vencimento.descricao'),
            TipoAlerta::MargemCorroida => __('alertas.margem_corroida.descricao', [
                'minima' => Formata::percentual($c['margem_corroida']['minima']),
                'queda' => Formata::numero($c['margem_corroida']['queda_minima'] * 100),
            ]),
            TipoAlerta::ComprarAgora => __('alertas.comprar_agora.descricao', ['minima' => Formata::dias($c['comprar_agora']['cobertura_minima_dias'])]),
        };
    }

    /**
     * Texto pronto para colar no WhatsApp (negrito com *asteriscos*).
     *
     * @param  list<Alerta>  $principais
     * @param  array<string, int>  $totais  natureza => centavos
     */
    public function whatsapp(array $principais, array $totais, CarbonInterface $referencia, bool $demonstracao): string
    {
        $linhas = ['*'.config('app.name').' — resumo de '.$referencia->format('d/m/Y').'*'];
        if ($demonstracao) {
            $linhas[] = '_Dados de demonstração (mercado fictício)_';
        }

        $linhas[] = '';
        $linhas[] = '*O que fazer esta semana:*';
        foreach ($principais as $i => $alerta) {
            $linhas[] = ($i + 1).'. *'.$alerta->produto.'* — '.$alerta->tipo->titulo();
            $linhas[] = '   '.Formata::reais($alerta->valorCentavos).' '.$this->legenda($alerta);
            $linhas[] = '   '.$this->acao($alerta);
        }

        $linhas[] = '';
        $linhas[] = '*Total de cada tipo* (não somar entre si):';
        foreach (Natureza::cases() as $natureza) {
            $linhas[] = '• '.$natureza->rotulo().': '.Formata::reais($totais[$natureza->value] ?? 0)
                .' ('.$this->legendaTotal($natureza).')';
        }

        return implode("\n", $linhas);
    }

    public function legendaTotal(Natureza $natureza): string
    {
        return __('alertas.totais.'.$natureza->value, [
            'dias' => Formata::dias(config('mercado.alertas.margem_corroida.dias_para_valor')),
        ]);
    }
}
