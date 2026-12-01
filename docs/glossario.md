# Glossário

Palavras usadas nos cenários (`features/`), no código e nas telas. Uma palavra, um significado.

| Termo | Significado |
|---|---|
| **ERP** | Sistema de gestão que o mercado já usa (caixa, estoque, cadastro). O Radar só lê dele. |
| **Fonte de dados** | De onde vêm produtos, vendas e custos: mercado fictício, CSV ou um adaptador de ERP. |
| **Importação** | Cópia dos dados da fonte para o banco do Radar. Cada uma substitui a anterior. |
| **Data de referência** | O "hoje" dos cálculos: o último dia com dados importados. |
| **Alerta** | Produto em que o dono está perdendo dinheiro, com valor em R$ e o que fazer. |
| **Falta na gôndola** | Vendia quase todo dia, parou de vender e o sistema ainda mostra estoque. Provável prateleira vazia ou estoque errado. |
| **Dinheiro parado** | Produto com estoque que não vende há muito tempo. |
| **Margem** | Quanto sobra do preço depois de pagar o custo: (preço − custo) ÷ preço. |
| **Margem corroída** | Margem abaixo do mínimo ou que caiu depois de aumento do fornecedor. |
| **Cobertura** | Para quantos dias de venda o estoque dá: estoque ÷ venda média diária. |
| **Comprar agora** | Cobertura abaixo do mínimo: o produto vai faltar logo. |
| **Curva ABC** | Classificação pelo faturamento: A = produtos que somam os primeiros 80%, B = próximos 15%, C = o resto. |
| **Natureza** | Tipo de dinheiro de um valor: **venda em risco** (faturamento), **dinheiro parado** (estoque pelo custo) ou **margem** (lucro). Naturezas diferentes não se somam. |
| **Resumo** | As 5 ações que mais valem dinheiro agora. |
| **Caso plantado** | Produto do mercado fictício montado para disparar (ou quase disparar) um alerta. Os testes conferem por ele. |
| **Faturamento** | Total vendido em R$ (quantidade × preço). Não é lucro. |
| **Foto dos alertas** | Lista dos alertas guardada a cada importação. É o histórico usado pelos resultados. |
| **Resultados dos ajustes** | O que voltou depois que o dono agiu num alerta, com prova nas vendas. |
| **Resolvido** | Alerta da foto com prova da ação: voltou a vender, vendeu depois que o estoque antigo acabaria ou vendeu com preço maior. |
| **Saiu sem prova** | Alerta que sumiu sem prova da ação (ex.: estoque zerou sem venda, custo baixou). Aparece sem valor. |
| **Vendas recuperadas** | Total dos resolvidos de falta na gôndola e comprar agora (natureza venda em risco). |
| **Dinheiro que voltou ao caixa** | Total vendido de produtos que estavam com dinheiro parado. |
| **Lucro a mais** | Diferença de preço × quantidade vendida no preço novo, nos alertas de margem resolvidos. |
| **Validade típica** | Quantos dias um produto da categoria costuma durar na prateleira. Estimativa na configuração, porque o ERP não informa a validade de cada lote. |
| **Excedente** | O que sobra quando a validade acabar, no ritmo atual: estoque − venda média diária × validade típica. |
| **Risco de vencimento** | Produto com excedente: o estoque dá para mais dias do que a validade. Valor = excedente × custo (natureza dinheiro parado). |
