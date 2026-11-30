# Contexto
Sou desenvolvedor e estou validando um produto: um sistema complementar para mercadinhos de cidade pequena. Ele lê dados do ERP que o mercado já usa (sem substituí-lo nem escrever nele) e mostra, em linguagem simples, onde o dono está perdendo dinheiro e o que fazer.

A primeira versão é uma demonstração para vender a ideia a um dono de mercado. Ainda não sei qual ERP ele usa, então os dados serão fictícios e a entrada precisa ser genérica. Quem vai ver a tela é um comerciante ocupado, não um técnico.

# Objetivo da primeira versão
Em menos de 1 minuto de demonstração, o dono entende: "isso me mostra dinheiro que eu não estava vendo".

# Stack
- Laravel (versão estável atual), SQLite, Blade com Tailwind. Livewire só se for necessário.
- Interface em português do Brasil, valores em R$, pensada primeiro para celular.
- Sem autenticação, multiempresa, filas, Docker ou API de IA nesta versão. Textos dos alertas vêm de modelos fixos.
- Antes de instalar, confira o que existe na máquina (PHP, Composer, Node) e me avise se faltar algo.

# Dados
- Modelo mínimo: produtos (código, nome, categoria, preço, custo, estoque), vendas (data, código, quantidade, preço unitário) e histórico de custo (data, código, custo).
- Importação por CSV atrás de uma interface (ex.: `FonteDeDados`), para que cada ERP vire um adaptador novo sem mexer nas regras.
- Nenhum dado de cliente ou CPF.
- Gere um mercado fictício com cerca de 200 produtos e 90 dias de vendas, com semente fixa e data de referência fixa. Plante casos conhecidos para cada alerta, para os testes conferirem.

# Os 4 alertas (limites num arquivo de configuração)
1. **Possível falta na gôndola:** vendeu em pelo menos 70% dos 28 dias anteriores, não vende há 3 dias e o sistema ainda mostra estoque. Valor: venda média diária x dias parados.
2. **Dinheiro parado:** tem estoque e não vende há 30 dias. Valor: estoque x custo.
3. **Margem corroída:** margem sobre o preço abaixo de 15%, ou queda de 5 pontos ou mais após aumento de custo. Mostrar preço sugerido para voltar à margem alvo.
4. **Comprar agora:** estoque cobre menos de 7 dias. Sugerir quantidade para 14 dias, priorizando a curva ABC (80/15/5 do faturamento).

Os cálculos são feitos em código, em classes separadas das telas, com testes. Trate divisão por zero, estoque negativo, custo ausente e produto novo sem histórico.

# Telas
1. **Resumo:** as 5 ações mais importantes da semana, cada uma com valor em R$ e uma frase do que fazer. Deixe claro o que é venda em risco, dinheiro parado ou margem; não some valores de naturezas diferentes.
2. **Lista por tipo de alerta**, com o "por que estou vendo isso".
3. **Importar CSV**, com modelo para baixar e erros explicados em linguagem simples.
4. Botão **"Copiar resumo para WhatsApp"**.

Marque na tela que são dados de demonstração.

# Como trabalhar
1. Primeiro, só planeje: estrutura de pastas, tabelas, etapas e dúvidas. Não escreva código até eu aprovar.
2. Depois, faça em etapas pequenas: (a) projeto e dados fictícios, (b) regras com testes, (c) telas, (d) importação CSV.
3. Ao fim de cada etapa, rode os testes, mostre o resultado, diga como eu vejo funcionando e pare para eu revisar.
4. Prefira a solução mais simples. Não adicione funcionalidades que não pedi; sugira no final.
5. Crie um `CLAUDE.md` curto com comandos, estrutura, convenções e a regra "o sistema nunca escreve no ERP do cliente".
