# language: pt
Funcionalidade: Comprar agora
  Para não perder venda por falta de produto
  Como dono do mercado
  Quero saber o que comprar antes de acabar e quanto comprar

  Regra: alerta quando o estoque cobre menos de 7 dias de venda; sugere comprar para 14 dias
    A venda média é dos últimos 28 dias (ou dos dias desde o cadastro, se o produto é novo).
    Estoque negativo conta como zero. A lista começa pelos produtos que mais faturam (curva A).

  Contexto:
    Dado que hoje é 27/11/2026

  Cenário: estoque para menos de 7 dias
    Dado o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 10
    E ele vende 4 por dia
    Quando eu abro a lista "Comprar agora"
    Então vejo "Arroz 5kg" valendo "R$ 502,20"
    E o cartão de "Arroz 5kg" diz "de venda em risco nos próximos 7 dias"
    E o cartão de "Arroz 5kg" diz "Compre 46: o estoque dá só para 2,5 dias. Custo estimado da compra: R$ 989,00."
    E o cartão de "Arroz 5kg" diz "Para 14 dias de venda precisa de 56. Compra sugerida: 46."

  Esquema do Cenário: limite de 7 dias de estoque
    Dado o produto "Feijão 1kg" com preço R$ 8,49, custo R$ 6,00 e estoque <estoque>
    E ele vende 2 por dia
    Quando eu abro a lista "Comprar agora"
    Então "Feijão 1kg" <resultado>

    Exemplos:
      | estoque | cobre    | resultado   |
      | 13      | 6,5 dias | aparece     |
      | 14      | 7 dias   | não aparece |

  Cenário: estoque zerado
    Dado o produto "Açúcar cristal 5kg" com preço R$ 21,90, custo R$ 16,40 e estoque 0
    E ele vendia 2 por dia e parou há 5 dias
    Quando eu abro a lista "Comprar agora"
    Então "Açúcar cristal 5kg" aparece
    E o cartão de "Açúcar cristal 5kg" diz "o estoque acabou"

  Cenário: estoque negativo no sistema conta como zero
    Dado o produto "Refrigerante cola 2L" com preço R$ 8,99, custo R$ 6,30 e estoque -6
    E ele vende 1 por dia
    Quando eu abro a lista "Comprar agora"
    Então "Refrigerante cola 2L" aparece
    E o cartão de "Refrigerante cola 2L" diz "Compre 14: o estoque acabou."
    E o cartão de "Refrigerante cola 2L" diz "Isso é erro de cadastro: contei como zero."

  Cenário: produto que não vende não precisa de compra
    Dado o produto "Cera líquida 750ml" com preço R$ 12,90, custo R$ 8,40 e estoque 0
    E a última venda dele foi há 40 dias
    Quando eu abro a lista "Comprar agora"
    Então "Cera líquida 750ml" não aparece

  Cenário: produto novo usa a média dos dias desde o cadastro
    Dado o produto "Iogurte grego 100g" com preço R$ 3,99, custo R$ 2,60 e estoque 15
    E ele foi cadastrado há 9 dias
    E ele vende 3 por dia
    Quando eu abro a lista "Comprar agora"
    Então "Iogurte grego 100g" aparece
    E o cartão de "Iogurte grego 100g" diz "Vende em média 3 por dia (últimos 10 dias)."

  Cenário: sem custo cadastrado sugere a quantidade, mas não o custo da compra
    Dado o produto "Detergente 500ml" sem custo cadastrado, com preço R$ 2,69 e estoque 1
    E ele vende 2 por dia
    Quando eu abro a lista "Comprar agora"
    Então o cartão de "Detergente 500ml" diz "Compre 27"
    E o cartão de "Detergente 500ml" não diz "Custo estimado"

  Cenário: quem mais fatura vem primeiro, mesmo valendo menos agora
    Dado o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 69
    E ele vende 10 por dia
    E o produto "Fermento em pó 100g" com preço R$ 4,49, custo R$ 3,00 e estoque 0
    E ele vende 1 por dia
    Quando eu abro a lista "Comprar agora"
    Então vejo "Arroz 5kg" valendo "R$ 27,90"
    E vejo "Fermento em pó 100g" valendo "R$ 31,43"
    E a lista mostra "Arroz 5kg" antes de "Fermento em pó 100g"
    E o cartão de "Arroz 5kg" diz "Curva A"
    E o cartão de "Fermento em pó 100g" diz "Curva C"
