<?php

/*
| Configuração do Radar do Mercado.
| Percentuais em fração (0.15 = 15%). Dias contados a partir da data de referência.
*/

return [

    // Mercado fictício usado na demonstração: mesma semente + mesma data = mesmos dados.
    'demo' => [
        'semente' => 20261127,
        'data_referencia' => '2026-11-27',
    ],

    'alertas' => [

        // Vendia quase todo dia, parou de vender e o sistema ainda mostra estoque.
        'falta_na_gondola' => [
            'janela_dias' => 28,          // dias olhados antes de parar
            'frequencia_minima' => 0.70,  // vendeu em pelo menos 70% desses dias
            'dias_sem_venda' => 3,        // parado há pelo menos 3 dias
            // a partir de dinheiro_parado.dias_sem_venda o produto vira "dinheiro parado"
        ],

        // Tem estoque e não vende há muito tempo.
        'dinheiro_parado' => [
            'dias_sem_venda' => 30,
        ],

        // O estoque dá para mais dias de venda do que a validade típica da categoria.
        'risco_de_vencimento' => [
            'janela_dias' => 28,          // dias usados para a venda média
            // Estimativa por categoria; categoria fora da lista não entra.
            // Validade menor que comprar_agora.cobertura_minima_dias (7) faria os dois alertas brigarem:
            // padaria, hortifrúti e açougue entram depois que "Comprar agora" respeitar a validade.
            'validade_dias' => [
                'Laticínios' => 20,
            ],
        ],

        // Margem sobre o preço: (preço - custo) / preço.
        'margem_corroida' => [
            'minima' => 0.15,             // abaixo disso, alerta
            'queda_minima' => 0.05,       // ou caiu 5 pontos ou mais depois de aumento de custo
            'alvo' => 0.20,               // margem usada no preço sugerido (na queda: a maior entre esta e a anterior)
            'dias_para_valor' => 30,      // valor = quanto deixa de ganhar nesses dias
        ],

        // Estoque acaba logo.
        'comprar_agora' => [
            'janela_dias' => 28,          // dias usados para a venda média
            'cobertura_minima_dias' => 7, // alerta se o estoque cobre menos que isso
            'cobertura_alvo_dias' => 14,  // quantidade sugerida cobre isso
        ],

        // Curva ABC pelo faturamento: A = primeiros 80%, B = próximos 15%, C = últimos 5%.
        'curva_abc' => [
            'limite_a' => 0.80,
            'limite_b' => 0.95,
        ],
    ],

    'resumo' => [
        'quantidade' => 5,
        'maximo_por_tipo' => 2,
    ],

    // Resultados dos ajustes: o que voltou depois que um alerta foi resolvido.
    'resultados' => [
        'periodo_dias' => 30,       // olha os alertas fotografados nesses últimos dias
        'janela_ganho_dias' => 30,  // o ganho de cada alerta conta por até esses dias depois de resolvido
    ],

];
