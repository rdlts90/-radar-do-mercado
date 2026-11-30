# language: pt
Funcionalidade: Margem corroída
  Para não trabalhar de graça depois que o fornecedor aumenta o preço
  Como dono do mercado
  Quero saber quais produtos têm margem baixa e qual preço cobrar

  Regra: alerta se a margem sobre o preço está abaixo de 15% ou caiu 5 pontos ou mais depois de um aumento de custo
    O preço sugerido volta à margem alvo de 20% (ou à margem de antes do aumento, se for maior).
    O valor é quanto ganharia a mais em 30 dias com o preço sugerido.

  Contexto:
    Dado que hoje é 27/11/2026

  Cenário: margem abaixo de 15%
    Dado o produto "Café torrado 500g" com preço R$ 18,90, custo R$ 16,90 e estoque 40
    E ele vende 3 por dia
    Quando eu abro a lista "Margem corroída"
    Então vejo "Café torrado 500g" valendo "R$ 200,70"
    E o cartão de "Café torrado 500g" diz "Reajuste o preço de R$ 18,90 para R$ 21,13."
    E o cartão de "Café torrado 500g" diz "sobram só 10,6% do preço. O mínimo recomendado é 15%."
    E o cartão de "Café torrado 500g" diz "Vendeu 90 nos últimos 30 dias."

  Esquema do Cenário: limite de 15% de margem
    Dado o produto "Arroz 5kg" com preço R$ 10,00, custo R$ <custo> e estoque 20
    Quando eu abro a lista "Margem corroída"
    Então "Arroz 5kg" <resultado>

    Exemplos:
      | custo | margem | resultado   |
      | 8,50  | 15%    | não aparece |
      | 8,51  | 14,9%  | aparece     |

  Cenário: margem caiu depois de aumento do fornecedor
    Dado o produto "Óleo de soja 900ml" com preço R$ 10,00, custo R$ 7,50 e estoque 20
    E o custo dele subiu de R$ 7,00 para R$ 7,50 há 20 dias
    Quando eu abro a lista "Margem corroída"
    Então "Óleo de soja 900ml" aparece
    E o cartão de "Óleo de soja 900ml" diz "O custo subiu de R$ 7,00 para R$ 7,50 e a margem caiu de 30% para 25%."
    E o cartão de "Óleo de soja 900ml" diz "Reajuste o preço de R$ 10,00 para R$ 10,72."
    E o cartão de "Óleo de soja 900ml" diz "a margem volta para 30%"

  Esquema do Cenário: queda de margem no limite de 5 pontos
    Dado o produto "Óleo de soja 900ml" com preço R$ 10,00, custo R$ <depois> e estoque 20
    E o custo dele subiu de R$ 7,00 para R$ <depois> há 20 dias
    Quando eu abro a lista "Margem corroída"
    Então "Óleo de soja 900ml" <resultado>

    Exemplos:
      | depois | queda      | resultado   |
      | 7,50   | 5 pontos   | aparece     |
      | 7,45   | 4,5 pontos | não aparece |

  Cenário: custo que baixou não é margem corroída
    Dado o produto "Óleo de soja 900ml" com preço R$ 10,00, custo R$ 7,00 e estoque 20
    E o custo dele baixou de R$ 8,00 para R$ 7,00 há 20 dias
    Quando eu abro a lista "Margem corroída"
    Então "Óleo de soja 900ml" não aparece

  Cenário: vendendo abaixo do custo
    Dado o produto "Açúcar 5kg" com preço R$ 10,00, custo R$ 11,00 e estoque 20
    Quando eu abro a lista "Margem corroída"
    Então "Açúcar 5kg" aparece
    E o cartão de "Açúcar 5kg" diz "está vendendo abaixo do custo"
    E o cartão de "Açúcar 5kg" diz "para R$ 13,75"

  Cenário: produto de preço zero não tem margem para calcular
    Dado o produto "Sacola retornável" com preço R$ 0,00, custo R$ 1,20 e estoque 50
    Quando eu abro a lista "Margem corroída"
    Então "Sacola retornável" não aparece

  Cenário: sem custo cadastrado não dá para calcular margem
    Dado o produto "Detergente 500ml" sem custo cadastrado, com preço R$ 2,69 e estoque 30
    E ele vende 3 por dia
    Quando eu abro a lista "Margem corroída"
    Então "Detergente 500ml" não aparece
