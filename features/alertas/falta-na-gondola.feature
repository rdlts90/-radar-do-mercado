# language: pt
Funcionalidade: Possível falta na gôndola
  Para não perder venda de um produto que acabou na prateleira sem eu perceber
  Como dono do mercado
  Quero saber quais produtos vendiam sempre, pararam de vender e o sistema ainda mostra estoque

  Regra: vendia em pelo menos 70% dos 28 dias antes de parar, está parado de 3 a 29 dias e tem estoque no sistema

  Contexto:
    Dado que hoje é 27/11/2026

  Cenário: produto que vendia todo dia e parou
    Dado o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 36
    E ele vendia 2 por dia e parou há 3 dias
    Quando eu abro a lista "Possível falta na gôndola"
    Então vejo "Leite integral 1L" valendo "R$ 30,00"
    E o cartão de "Leite integral 1L" diz "de venda perdida em 3 dias"
    E o cartão de "Leite integral 1L" diz "o sistema diz que tem 36, mas não sai nenhum há 3 dias"
    E o cartão de "Leite integral 1L" diz "teve venda em 28 dos 28 dias antes de parar"
    E o cartão de "Leite integral 1L" diz "Conta: 2 por dia × R$ 5,00 × 3 dias = R$ 30,00."

  Esquema do Cenário: há quantos dias parou de vender
    Dado o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 36
    E ele vendia 2 por dia e parou há <dias> dias
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Leite integral 1L" <resultado>

    Exemplos:
      | dias | resultado   |
      | 2    | não aparece |
      | 3    | aparece     |
      | 29   | aparece     |
      | 30   | não aparece |

  Esquema do Cenário: em quantos dias vendia antes de parar
    Dado o produto "Pão de forma 500g" com preço R$ 8,99, custo R$ 6,30 e estoque 10
    E ele vendeu em <dias> dos 28 dias antes de parar há 3 dias
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Pão de forma 500g" <resultado>

    Exemplos: 20 dias são 71%, 19 dias são 68%
      | dias | resultado   |
      | 20   | aparece     |
      | 19   | não aparece |

  Esquema do Cenário: sem estoque no sistema não é falta na gôndola, é ruptura
    Dado o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque <estoque>
    E ele vendia 2 por dia e parou há 5 dias
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Leite integral 1L" não aparece

    Exemplos:
      | estoque |
      | 0       |
      | -3      |

  Cenário: produto novo ainda não tem 28 dias de histórico para comparar
    Dado o produto "Iogurte grego 100g" com preço R$ 3,99, custo R$ 2,60 e estoque 30
    E ele foi cadastrado há 15 dias
    E ele vendia 1 por dia e parou há 3 dias
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Iogurte grego 100g" não aparece
