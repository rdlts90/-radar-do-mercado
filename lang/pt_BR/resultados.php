<?php

/*
| Textos da tela de resultados dos ajustes. Os :marcadores são trocados pelos números de cada produto.
*/

return [

    'situacao' => [
        'resolvido' => 'Resolvido',
        'sem_prova' => 'Saiu sem prova',
    ],

    // Legenda do valor de cada cartão resolvido, por tipo de alerta.
    'legenda' => [
        'falta_na_gondola' => 'vendas que voltaram',
        'comprar_agora' => 'vendas garantidas pela compra',
        'dinheiro_parado' => 'dinheiro que voltou ao caixa',
        'margem_corroida' => 'lucro a mais',
    ],

    'conta' => [
        'falta_na_gondola' => 'Voltou a vender em :data: :quantidade vendidos × :preco = :valor.',
        'comprar_agora' => 'O estoque de :foto acabaria em :acabaria. Desde então vendeu :quantidade × :preco = :valor.',
        'dinheiro_parado' => 'Vendeu :quantidade × :preco = :valor. Ainda tem :estoque em estoque.',
        'margem_corroida' => 'O preço subiu de :antes para :depois em :data: :quantidade vendidos × :preco = :valor.',
        'limitado' => 'Contei só os :dias dias depois de resolvido: de :de a :ate.',
    ],

    'sem_prova' => [
        'falta_na_gondola' => 'O alerta sumiu, mas o produto não voltou a vender. Confira o estoque.',
        'comprar_agora' => 'O alerta sumiu, mas não houve venda depois de :acabaria.',
        'dinheiro_parado' => 'O estoque baixou de :antes para :agora sem nenhuma venda. Confira se foi perda, vencimento ou baixa manual.',
        'margem_corroida' => 'O preço não mudou: a margem melhorou porque o custo baixou.',
    ],

    // Totais por natureza (nunca somados entre si).
    'totais' => [
        'venda_em_risco' => 'Vendas recuperadas',
        'dinheiro_parado' => 'Dinheiro que voltou ao caixa',
        'margem' => 'Lucro a mais',
    ],

    'resumo' => 'Nos últimos :dias dias, depois de agir nos alertas: :partes.',
    'resumo_partes' => [
        'venda_em_risco' => ':valor em vendas recuperadas',
        'dinheiro_parado' => ':valor de dinheiro que voltou ao caixa',
        'margem' => ':valor de lucro a mais',
    ],

    'abertos' => '{1} :n alerta continua aberto|[2,*] :n alertas continuam abertos',
    'primeira_importacao' => 'Os resultados aparecem a partir da segunda importação: o sistema compara os alertas de uma importação com o que aconteceu depois.',
    'nenhum' => 'Nenhum alerta saiu da lista nos últimos :dias dias.',

];
