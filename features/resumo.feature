# language: pt
Funcionalidade: Resumo da semana
  Para saber em menos de 1 minuto onde agir primeiro
  Como dono do mercado
  Quero ver as ações que mais valem dinheiro, sem misturar tipos de dinheiro diferentes

  Regra: mostra as 5 ações de maior valor, com no máximo 2 do mesmo tipo

  Contexto:
    Dado que o mercado fictício foi carregado

  Cenário: as 5 ações que mais valem dinheiro
    Quando eu abro o resumo
    Então o resumo mostra, nesta ordem:
      | produto                      | valor      |
      | Arroz tipo 1 5kg Campo Bom   | R$ 1.109,03 |
      | Panetone 400g                | R$ 672,00  |
      | Açúcar cristal 5kg Campo Bom | R$ 481,80  |
      | Leite integral 1L Vale Verde | R$ 276,07  |
      | Kit presente sabonetes       | R$ 264,00  |

  Cenário: no máximo 2 ações do mesmo tipo
    O refrigerante vale mais que o kit de sabonetes, mas já há 2 ações de "Comprar agora".

    Quando eu abro o resumo
    Então "Refrigerante cola 2L Campo Bom" não aparece
    Quando eu abro a lista "Comprar agora"
    Então vejo "Refrigerante cola 2L Campo Bom" valendo "R$ 321,39"

  Cenário: totais separados por tipo de dinheiro
    Quando eu abro o resumo
    Então o total de "Venda em risco" é "R$ 2.332,90"
    E o total de "Dinheiro parado" é "R$ 1.024,03"
    E o total de "Margem" é "R$ 420,66"
    E vejo o aviso "não some um com o outro"

  Cenário: resumo pronto para mandar no WhatsApp
    Quando eu abro o resumo
    Então vejo o aviso "Copiar resumo para WhatsApp"
    E o texto para o WhatsApp contém:
      """
      *Radar do Mercado — resumo de 27/11/2026*
      _Dados de demonstração (mercado fictício)_
      1. *Arroz tipo 1 5kg Campo Bom* — Comprar agora
      R$ 1.109,03 de venda em risco nos próximos 7 dias
      Compre 101: o estoque dá só para 2,4 dias. Custo estimado da compra: R$ 2.171,50.
      • Venda em risco: R$ 2.332,90 (falta na gôndola + comprar agora)
      • Dinheiro parado: R$ 1.024,03 (empatado no estoque, pelo custo)
      • Margem: R$ 420,66 (a mais em 30 dias com os preços sugeridos)
      """
