# language: pt
Funcionalidade: Resultados dos ajustes
  Para mostrar ao cliente que agir nos alertas fez diferença
  Como dono do mercado
  Quero ver quanto dinheiro voltou depois que resolvi cada alerta

  Regra: só conta dinheiro com prova nos dados
    Cada importação guarda uma foto dos alertas daquele dia. Um alerta da foto que não aparece mais hoje
    é "Resolvido" só se os dados mostram a ação do dono:
    - Falta na gôndola: o produto voltou a vender. Conta o que vendeu desde então.
    - Comprar agora: houve venda depois do dia em que o estoque antigo acabaria. Conta essas vendas.
    - Dinheiro parado: o produto vendeu. Conta o que entrou no caixa.
    - Margem corroída: o preço subiu. Conta a diferença de preço × quantidade vendida no preço novo.
    Sem essa prova, o alerta aparece como "Saiu sem prova" e não soma nada.
    Olha os alertas dos últimos 30 dias; o ganho de cada um conta por até 30 dias depois de resolvido.

  Contexto:
    Dado que hoje é 27/11/2026

  Cenário: falta na gôndola resolvida: o produto voltou a vender
    Dado que em 20/11/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 10 por dia de 22/11/2026 a 27/11/2026
    Quando eu abro os resultados
    Então "Leite integral 1L" está como "Resolvido"
    E vejo "Leite integral 1L" valendo "R$ 300,00"
    E o cartão de "Leite integral 1L" diz "vendas que voltaram"
    E o cartão de "Leite integral 1L" diz "Voltou a vender em 22/11/2026: 60 vendidos × R$ 5,00 = R$ 300,00."

  Cenário: compra feita a tempo: vendas que só aconteceram porque o estoque foi reposto
    Dado que em 20/11/2026 o "Arroz 5kg" estava em "Comprar agora" com estoque para 2 dias
    E o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 80
    E ele vendeu 4 por dia de 01/11/2026 a 27/11/2026
    Quando eu abro os resultados
    Então "Arroz 5kg" está como "Resolvido"
    E vejo "Arroz 5kg" valendo "R$ 669,60"
    E o cartão de "Arroz 5kg" diz "vendas garantidas pela compra"
    E o cartão de "Arroz 5kg" diz "O estoque de 20/11/2026 acabaria em 22/11/2026. Desde então vendeu 24 × R$ 27,90 = R$ 669,60."

  Cenário: dinheiro parado que voltou ao caixa, mesmo vendendo só uma parte
    Dado que em 20/11/2026 o "Panetone 400g" estava em "Dinheiro parado" com 48 em estoque
    E o produto "Panetone 400g" com preço R$ 19,90, custo R$ 14,00 e estoque 18
    E ele vendeu 5 por dia de 22/11/2026 a 27/11/2026
    Quando eu abro os resultados
    Então "Panetone 400g" está como "Resolvido"
    E vejo "Panetone 400g" valendo "R$ 597,00"
    E o cartão de "Panetone 400g" diz "dinheiro que voltou ao caixa"
    E o cartão de "Panetone 400g" diz "Vendeu 30 × R$ 19,90 = R$ 597,00. Ainda tem 18 em estoque."

  Cenário: margem corrigida com preço novo
    Dado que em 20/11/2026 o "Óleo de soja 900ml" estava em "Margem corroída" vendendo a R$ 8,49
    E o produto "Óleo de soja 900ml" com preço R$ 9,73, custo R$ 7,10 e estoque 60
    E ele vendeu 5 por dia de 01/11/2026 a 21/11/2026 a R$ 8,49
    E ele vendeu 5 por dia de 22/11/2026 a 27/11/2026
    Quando eu abro os resultados
    Então "Óleo de soja 900ml" está como "Resolvido"
    E vejo "Óleo de soja 900ml" valendo "R$ 37,20"
    E o cartão de "Óleo de soja 900ml" diz "lucro a mais"
    E o cartão de "Óleo de soja 900ml" diz "O preço subiu de R$ 8,49 para R$ 9,73 em 22/11/2026: 30 vendidos × R$ 1,24 = R$ 37,20."

  Cenário: estoque que sumiu sem venda não conta como dinheiro recuperado
    Dado que em 20/11/2026 o "Kit presente sabonetes" estava em "Dinheiro parado" com 12 em estoque
    E o produto "Kit presente sabonetes" com preço R$ 34,90, custo R$ 22,00 e estoque 0
    E ele nunca vendeu
    Quando eu abro os resultados
    Então "Kit presente sabonetes" está como "Saiu sem prova"
    E o cartão de "Kit presente sabonetes" diz "O estoque baixou de 12 para 0 sem nenhuma venda. Confira se foi perda, vencimento ou baixa manual."
    E o cartão de "Kit presente sabonetes" não diz "R$"

  Cenário: margem que melhorou porque o fornecedor baixou o custo não é ajuste do dono
    Dado que em 20/11/2026 o "Café torrado 500g" estava em "Margem corroída" vendendo a R$ 18,90
    E o produto "Café torrado 500g" com preço R$ 18,90, custo R$ 15,00 e estoque 40
    E ele vende 3 por dia
    Quando eu abro os resultados
    Então "Café torrado 500g" está como "Saiu sem prova"
    E o cartão de "Café torrado 500g" diz "O preço não mudou: a margem melhorou porque o custo baixou."

  Cenário: alerta que continua aberto não conta dinheiro
    Dado que em 20/11/2026 o "Panetone 400g" estava em "Dinheiro parado" com 48 em estoque
    E o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque 48
    E a última venda dele foi há 75 dias
    Quando eu abro os resultados
    Então "Panetone 400g" não aparece
    E vejo o aviso "1 alerta continua aberto"

  Esquema do Cenário: só entram os alertas dos últimos 30 dias
    Dado que em <data> o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 10 por dia de 28/10/2026 a 27/11/2026
    Quando eu abro os resultados
    Então "Leite integral 1L" <resultado>

    Exemplos:
      | data       | há      | resultado   |
      | 28/10/2026 | 30 dias | aparece     |
      | 27/10/2026 | 31 dias | não aparece |

  Cenário: o ganho de um alerta resolvido conta por no máximo 30 dias
    Dado que os resultados olham os últimos 60 dias
    E que em 01/10/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 1 por dia de 02/10/2026 a 27/11/2026
    Quando eu abro os resultados
    Então vejo "Leite integral 1L" valendo "R$ 150,00"
    E o cartão de "Leite integral 1L" diz "Contei só os 30 dias depois de resolvido: de 02/10/2026 a 31/10/2026."

  Cenário: alerta resolvido que voltou mantém o ganho e aparece de novo como alerta
    Dado que em 10/11/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E que em 24/11/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 10 por dia de 01/10/2026 a 08/11/2026
    E ele vendeu 10 por dia de 12/11/2026 a 20/11/2026
    Quando eu abro os resultados
    Então "Leite integral 1L" está como "Resolvido"
    E vejo "Leite integral 1L" valendo "R$ 450,00"
    E vejo o aviso "1 alerta continua aberto"
    Quando eu abro a lista "Possível falta na gôndola"
    Então "Leite integral 1L" aparece

  Cenário: totais do que voltou, separados por tipo de dinheiro
    Dado que em 20/11/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 10 por dia de 22/11/2026 a 27/11/2026
    E que em 20/11/2026 o "Arroz 5kg" estava em "Comprar agora" com estoque para 2 dias
    E o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 80
    E ele vendeu 4 por dia de 01/11/2026 a 27/11/2026
    E que em 20/11/2026 o "Panetone 400g" estava em "Dinheiro parado" com 48 em estoque
    E o produto "Panetone 400g" com preço R$ 19,90, custo R$ 14,00 e estoque 18
    E ele vendeu 5 por dia de 22/11/2026 a 27/11/2026
    E que em 20/11/2026 o "Kit presente sabonetes" estava em "Dinheiro parado" com 12 em estoque
    E o produto "Kit presente sabonetes" com preço R$ 34,90, custo R$ 22,00 e estoque 0
    Quando eu abro os resultados
    Então o total de "Vendas recuperadas" é "R$ 969,60"
    E o total de "Dinheiro que voltou ao caixa" é "R$ 597,00"
    E o total de "Lucro a mais" é "R$ 0,00"
    E vejo o aviso "não some um com o outro"

  Cenário: o lucro a mais soma os ajustes de preço de produtos de categorias diferentes
    Dado que em 30/10/2026 o "Cerveja lata 350ml" estava em "Margem corroída" vendendo a R$ 3,99
    E o produto "Cerveja lata 350ml" com preço R$ 4,49, custo R$ 3,40 e estoque 200
    E ele é da categoria "Bebidas"
    E ele vendeu 10 por dia de 01/10/2026 a 30/10/2026 a R$ 3,99
    E ele vendeu 10 por dia de 31/10/2026 a 27/11/2026
    E que em 30/10/2026 o "Queijo prato kg" estava em "Margem corroída" vendendo a R$ 47,90
    E o produto "Queijo prato kg" com preço R$ 54,90, custo R$ 42,00 e estoque 30
    E ele é da categoria "Açougue e Frios"
    E ele vendeu 1,5 por dia de 01/10/2026 a 30/10/2026 a R$ 47,90
    E ele vendeu 1,5 por dia de 31/10/2026 a 27/11/2026
    Quando eu abro os resultados
    Então vejo "Cerveja lata 350ml" valendo "R$ 140,00"
    E o cartão de "Cerveja lata 350ml" diz "O preço subiu de R$ 3,99 para R$ 4,49 em 31/10/2026: 280 vendidos × R$ 0,50 = R$ 140,00."
    E vejo "Queijo prato kg" valendo "R$ 294,00"
    E o cartão de "Queijo prato kg" diz "O preço subiu de R$ 47,90 para R$ 54,90 em 31/10/2026: 42 vendidos × R$ 7,00 = R$ 294,00."
    E o total de "Lucro a mais" é "R$ 434,00"

  Cenário: a demonstração mostra lucro a mais em produtos de categorias diferentes
    Dado que o mercado fictício foi carregado
    Quando eu abro os resultados
    Então "Molho de tomate 340g" está como "Resolvido"
    E "Cerveja lata 350ml Campo Bom" está como "Resolvido"
    E "Queijo prato kg" está como "Resolvido"
    E "Papel higiênico 12 rolos Campo Bom" está como "Resolvido"
    E o total de "Lucro a mais" passa de "R$ 400,00"

  Cenário: o resumo lembra o que já voltou
    Dado que em 20/11/2026 o "Leite integral 1L" estava em "Possível falta na gôndola"
    E o produto "Leite integral 1L" com preço R$ 5,00, custo R$ 3,50 e estoque 40
    E ele vendeu 10 por dia de 22/11/2026 a 27/11/2026
    Quando eu abro o resumo
    Então vejo o aviso "Nos últimos 30 dias, depois de agir nos alertas: R$ 300,00 em vendas recuperadas"

  Cenário: na primeira importação ainda não há resultado para mostrar
    Dado o produto "Arroz 5kg" com preço R$ 27,90, custo R$ 21,50 e estoque 100
    E ele vende 2 por dia
    Quando eu abro os resultados
    Então vejo o aviso "Os resultados aparecem a partir da segunda importação"

  Cenário: a demonstração já mostra resultados
    Dado que o mercado fictício foi carregado
    Quando eu abro os resultados
    Então vejo o aviso "Resolvido"
    E vejo o aviso "Saiu sem prova"
    E vejo o aviso "Dados de demonstração"
