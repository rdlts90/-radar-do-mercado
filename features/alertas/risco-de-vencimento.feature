# language: pt
Funcionalidade: Risco de vencimento
  Para não jogar produto vencido no lixo
  Como dono do mercado
  Quero saber, com tempo de fazer promoção, quais produtos não vão vender antes de vencer

  Regra: o estoque dá para mais dias de venda do que a validade típica da categoria
    A venda média é a dos últimos 28 dias. O que não vende dentro da validade é o excedente.
    Valor = excedente × custo. A validade típica de cada categoria fica na configuração: é uma estimativa,
    porque o sistema do mercado não informa a data de validade de cada lote.

  Contexto:
    Dado que hoje é 27/11/2026
    E que a validade típica de "Laticínios" é de 20 dias

  Cenário: estoque maior do que dá para vender antes de vencer
    Dado o produto "Iogurte natural 170g" com preço R$ 3,99, custo R$ 2,60 e estoque 90
    E ele é da categoria "Laticínios"
    E ele vende 3 por dia
    Quando eu abro a lista "Risco de vencimento"
    Então vejo "Iogurte natural 170g" valendo "R$ 78,00"
    E o cartão de "Iogurte natural 170g" diz "pode vencer na prateleira (pelo custo)"
    E o cartão de "Iogurte natural 170g" diz "Faça promoção agora: no ritmo atual, sobram cerca de 30 quando a validade acabar. Comece com 20% de desconto; se não acelerar em uma semana, vá para 40%."
    E o cartão de "Iogurte natural 170g" diz "Vende em média 3 por dia (últimos 28 dias)."
    E o cartão de "Iogurte natural 170g" diz "O estoque de 90 dá para 30 dias, mas Laticínios costuma vencer em 20 dias."
    E o cartão de "Iogurte natural 170g" diz "Conta: 90 − 3 × 20 = 30 que devem sobrar × custo de R$ 2,60 = R$ 78,00."
    E o cartão de "Iogurte natural 170g" diz "A validade é uma estimativa da categoria: confira a data na embalagem."

  Esquema do Cenário: só alerta quando o estoque passa do que vende dentro da validade
    Dado o produto "Iogurte natural 170g" com preço R$ 3,99, custo R$ 2,60 e estoque <estoque>
    E ele é da categoria "Laticínios"
    E ele vende 3 por dia
    Quando eu abro a lista "Risco de vencimento"
    Então "Iogurte natural 170g" <resultado>

    Exemplos:
      | estoque | dias de venda | resultado   |
      | 60      | 20            | não aparece |
      | 61      | 20,3          | aparece     |

  Cenário: categoria sem validade configurada não gera alerta
    Dado o produto "Sabão em pó 1kg" com preço R$ 12,90, custo R$ 9,00 e estoque 300
    E ele é da categoria "Limpeza"
    E ele vende 2 por dia
    Quando eu abro a lista "Risco de vencimento"
    Então "Sabão em pó 1kg" não aparece

  Cenário: produto que parou de vender fica só em "Possível falta na gôndola"
    Dado o produto "Iogurte natural 170g" com preço R$ 3,99, custo R$ 2,60 e estoque 90
    E ele é da categoria "Laticínios"
    E ele vendia 3 por dia e parou há 5 dias
    Quando eu abro a lista "Risco de vencimento"
    Então "Iogurte natural 170g" não aparece
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Iogurte natural 170g" aparece

  Cenário: sem custo cadastrado o alerta aparece, mas sem valor
    Dado o produto "Iogurte natural 170g" sem custo cadastrado, com preço R$ 3,99 e estoque 90
    E ele é da categoria "Laticínios"
    E ele vende 3 por dia
    Quando eu abro a lista "Risco de vencimento"
    Então "Iogurte natural 170g" aparece
    E o cartão de "Iogurte natural 170g" diz "custo não cadastrado"

  Cenário: o total entra junto com o dinheiro parado
    Dado o produto "Iogurte natural 170g" com preço R$ 3,99, custo R$ 2,60 e estoque 90
    E ele é da categoria "Laticínios"
    E ele vende 3 por dia
    E o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque 48
    E a última venda dele foi há 30 dias
    Quando eu abro o resumo
    Então o total de "Dinheiro parado" é "R$ 750,00"

  Cenário: a demonstração mostra um produto com risco de vencimento
    Dado que o mercado fictício foi carregado
    Quando eu abro a lista "Risco de vencimento"
    Então "Iogurte natural 170g" aparece
