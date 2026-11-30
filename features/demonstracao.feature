# language: pt
Funcionalidade: Demonstração para o dono do mercado
  Para vender a ideia em menos de 1 minuto
  Como desenvolvedor
  Quero abrir o sistema com um mercado fictício que já mostra dinheiro escondido

  Cenário: abrir o resumo com os dados de demonstração
    Dado que o mercado fictício foi carregado
    Quando eu abro o resumo
    Então vejo o aviso "Dados de demonstração"
    E vejo a ação "Arroz tipo 1 5kg Campo Bom" valendo "R$ 1.109,03"

  Cenário: abrir o sistema antes de carregar qualquer dado
    Quando eu abro o resumo
    Então vejo o aviso "Ainda não há dados do mercado"
    E não vejo o aviso "Dados de demonstração"

  Cenário: dados de verdade não mostram o aviso de demonstração
    Dado o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 100
    E ele vende 2 por dia
    Quando eu abro o resumo
    Então não vejo o aviso "Dados de demonstração"
    E vejo o aviso "Nenhum alerta agora"
