<?php

/*
| Modelos fixos dos textos dos alertas. Os :marcadores são trocados pelos números de cada produto.
*/

return [

    // Legenda dos totais por natureza (cada um é de um tipo de dinheiro diferente).
    'totais' => [
        'venda_em_risco' => 'falta na gôndola + comprar agora',
        'dinheiro_parado' => 'empatado no estoque, pelo custo',
        'margem' => 'a mais em :dias com os preços sugeridos',
    ],

    'falta_na_gondola' => [
        'descricao' => 'Produtos que vendiam quase todo dia, pararam de vender há :dias_minimo dias ou mais e o sistema ainda mostra estoque. Normalmente acabou na prateleira, ficou no depósito ou o estoque do sistema está errado.',
        'acao' => 'Confira a prateleira: o sistema diz que tem :estoque, mas não sai nenhum há :dias.',
        'legenda' => 'de venda perdida em :dias',
        'porque' => [
            'frequencia' => 'Vendia quase todo dia: teve venda em :com_venda dos :janela dias antes de parar.',
            'media' => 'Vendia em média :media por dia, a :preco cada.',
            'parado' => 'Está há :dias sem nenhuma venda, mas o sistema ainda mostra :estoque em estoque.',
            'conta' => 'Conta: :media por dia × :preco × :dias = :valor.',
        ],
    ],

    'dinheiro_parado' => [
        'descricao' => 'Produtos com estoque que não vendem há :dias_minimo dias ou mais. É dinheiro empatado na prateleira.',
        'acao' => 'Faça uma promoção, monte um combo ou negocie a troca com o fornecedor.',
        'acao_sem_custo' => 'Faça uma promoção ou combo. Cadastre o custo para saber quanto dinheiro está parado.',
        'legenda' => 'empatado no estoque (pelo custo)',
        'legenda_sem_custo' => 'custo não cadastrado',
        'porque' => [
            'ultima_venda' => 'A última venda foi há :dias.',
            'nunca_vendeu' => 'Não teve nenhuma venda nos últimos :dias.',
            'estoque' => 'O sistema mostra :estoque em estoque.',
            'conta' => 'Conta: :estoque × custo de :custo = :valor.',
            'sem_custo' => 'O custo deste produto não está cadastrado, por isso não dá para calcular o valor.',
        ],
    ],

    'risco_de_vencimento' => [
        'descricao' => 'Produtos com mais estoque do que vendem antes da validade típica da categoria. Faça promoção cedo, enquanto ainda dá para vender com pouco desconto.',
        'acao' => 'Faça promoção agora: no ritmo atual, sobram cerca de :excedente quando a validade acabar. Comece com 20% de desconto; se não acelerar em uma semana, vá para 40%.',
        'legenda' => 'pode vencer na prateleira (pelo custo)',
        'legenda_sem_custo' => 'custo não cadastrado',
        'porque' => [
            'media' => 'Vende em média :media por dia (últimos :dias).',
            'estoque' => 'O estoque de :estoque dá para :cobertura, mas :categoria costuma vencer em :validade.',
            'conta' => 'Conta: :estoque − :media × :validade_numero = :excedente que devem sobrar × custo de :custo = :valor.',
            'sem_custo' => 'Devem sobrar :excedente. O custo deste produto não está cadastrado, por isso não dá para calcular o valor.',
            'estimativa' => 'A validade é uma estimativa da categoria: confira a data na embalagem.',
        ],
    ],

    'margem_corroida' => [
        'descricao' => 'Produtos em que sobra pouco do preço depois de pagar o custo (menos de :minima) ou em que a margem caiu :queda pontos ou mais depois de um aumento do fornecedor.',
        'acao' => 'Reajuste o preço de :preco para :sugerido.',
        'legenda' => 'a mais em :dias com o preço sugerido',
        'porque' => [
            'abaixo' => 'Custa :custo e vende por :preco: sobram só :margem do preço. O mínimo recomendado é :minima.',
            'prejuizo' => 'Custa :custo e vende por :preco: está vendendo abaixo do custo.',
            'queda' => 'O custo subiu de :anterior para :custo e a margem caiu de :antes para :margem.',
            'sugerido' => 'Com :sugerido, a margem volta para :alvo.',
            'conta' => 'Vendeu :quantidade nos últimos :dias. Com o preço novo: :quantidade × (:sugerido − :preco) = :valor a mais.',
        ],
    ],

    'comprar_agora' => [
        'descricao' => 'Produtos cujo estoque não dá para :minima de venda. A lista começa pelos que mais faturam (curva A).',
        'acao' => 'Compre :quantidade: o estoque dá só para :cobertura.',
        'acao_zerado' => 'Compre :quantidade: o estoque acabou.',
        'custo_compra' => 'Custo estimado da compra: :custo.',
        'legenda' => 'de venda em risco nos próximos :dias',
        'porque' => [
            'media' => 'Vende em média :media por dia (últimos :dias).',
            'estoque' => 'O sistema mostra :estoque em estoque, que dá para :cobertura.',
            'zerado' => 'O estoque está zerado.',
            'negativo' => 'O sistema mostra estoque negativo (:estoque). Isso é erro de cadastro: contei como zero.',
            'sugestao' => 'Para :alvo de venda precisa de :total. Compra sugerida: :quantidade.',
            'curva' => 'Curva :curva: :explicacao',
            'conta' => 'Conta: :media por dia × :preco × :faltam que faltam para chegar a :minima = :valor.',
        ],
        'curvas' => [
            'A' => 'está entre os produtos que mais faturam.',
            'B' => 'faturamento médio.',
            'C' => 'fatura pouco.',
        ],
    ],

];
