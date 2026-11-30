# language: pt
Funcionalidade: Dinheiro parado
  Para não deixar dinheiro empatado na prateleira
  Como dono do mercado
  Quero saber quais produtos têm estoque e não vendem há muito tempo

  Regra: tem estoque e não vende há 30 dias ou mais; o valor é estoque × custo

  Contexto:
    Dado que hoje é 27/11/2026

  Cenário: produto parado há 30 dias
    Dado o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque 48
    E a última venda dele foi há 30 dias
    Quando eu abro a lista "Dinheiro parado"
    Então vejo "Panetone 400g" valendo "R$ 672,00"
    E o cartão de "Panetone 400g" diz "empatado no estoque (pelo custo)"
    E o cartão de "Panetone 400g" diz "Faça uma promoção, monte um combo ou negocie a troca com o fornecedor."
    E o cartão de "Panetone 400g" diz "A última venda foi há 30 dias."
    E o cartão de "Panetone 400g" diz "Conta: 48 × custo de R$ 14,00 = R$ 672,00."

  Esquema do Cenário: há quantos dias não vende
    Dado o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque 48
    E a última venda dele foi há <dias> dias
    Quando eu abro a lista "Dinheiro parado"
    Então "Panetone 400g" <resultado>

    Exemplos:
      | dias | resultado   |
      | 29   | não aparece |
      | 30   | aparece     |

  Cenário: produto que nunca vendeu conta desde o cadastro
    Dado o produto "Kit presente sabonetes" com preço R$ 34,90, custo R$ 22,00 e estoque 12
    E ele nunca vendeu
    Quando eu abro a lista "Dinheiro parado"
    Então vejo "Kit presente sabonetes" valendo "R$ 264,00"
    E o cartão de "Kit presente sabonetes" diz "Não teve nenhuma venda nos últimos 89 dias."

  Cenário: produto recém-cadastrado ainda não é dinheiro parado
    Dado o produto "Biscoito integral 200g" com preço R$ 5,99, custo R$ 4,00 e estoque 24
    E ele foi cadastrado há 5 dias
    E ele nunca vendeu
    Quando eu abro a lista "Dinheiro parado"
    Então "Biscoito integral 200g" não aparece

  Cenário: sem custo cadastrado o alerta aparece, mas sem valor
    Dado o produto "Vela aromática" sem custo cadastrado, com preço R$ 10,00 e estoque 10
    E a última venda dele foi há 40 dias
    Quando eu abro a lista "Dinheiro parado"
    Então "Vela aromática" aparece
    E o cartão de "Vela aromática" diz "custo não cadastrado"
    E o cartão de "Vela aromática" diz "Cadastre o custo para saber quanto dinheiro está parado."

  Cenário: sem custo e sem nenhuma venda não dá para saber há quanto tempo está parado
    Dado o produto "Vela aromática" sem custo cadastrado, com preço R$ 10,00 e estoque 10
    E ele nunca vendeu
    Quando eu abro a lista "Dinheiro parado"
    Então "Vela aromática" não aparece

  Esquema do Cenário: sem estoque não há dinheiro parado
    Dado o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque <estoque>
    E a última venda dele foi há 40 dias
    Quando eu abro a lista "Dinheiro parado"
    Então "Panetone 400g" não aparece

    Exemplos:
      | estoque |
      | 0       |
      | -5      |
