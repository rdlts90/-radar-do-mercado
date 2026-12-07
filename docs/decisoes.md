# Decisões

Uma linha de contexto, a decisão e o porquê. A mais nova fica embaixo. Para mudar uma decisão, escreva uma nova que substitui a antiga (não apague).

### 1. O sistema nunca escreve no ERP do cliente — 2026-11-29
Só lê (CSV ou adaptador) e grava no próprio SQLite. **Por quê:** confiança do cliente e zero risco de estragar a operação dele.

### 2. Dinheiro em centavos (`int`), quantidade em `float` — 2026-11-29
**Por quê:** evitar erro de arredondamento; `float` na quantidade aceita produto a granel (kg).

### 3. Valores de naturezas diferentes nunca se somam — 2026-11-29
Venda em risco, dinheiro parado e margem aparecem separados. **Por quê:** somar faturamento com estoque e lucro dá um número bonito e falso.

### 4. Limites dos alertas — 2026-11-29
Falta na gôndola só de 3 a 29 dias parado (a partir de 30 vira dinheiro parado). Margem alvo 20%; na queda após aumento de custo, volta à margem anterior se for maior. Valor da margem = quanto ganharia a mais em 30 dias. Tudo em `config/mercado.php`.

### 5. Resumo: 5 maiores por valor, no máximo 2 por tipo — 2026-11-29
Sem garantir uma ação de cada natureza. **Por quê:** escolha do dono do produto; manter simples.

### 6. BDD com Behat e Gherkin em português — 2026-11-30
Regras de negócio são especificadas em `features/*.feature` antes do código e rodam como teste. PHPUnit fica para o que é técnico (formatação, importador, gerador de dados). **Por quê:** a especificação é lida pelo negócio e nunca fica desatualizada; serve de material para apresentar a metodologia.

### 7. Resultados dos ajustes (próxima funcionalidade) — 2026-11-30
Mostrar o que o mercado recuperou depois de resolver alertas. Período padrão de 30 dias e ganho contado por até 30 dias após resolvido (ambos configuráveis). Só conta dinheiro com prova nos dados (venda, preço novo ou estoque reposto); alerta que some sem prova aparece com aviso e sem valor. Alerta resolvido que volta aparece de novo como alerta normal.

### 8. Regras documentadas em cenários; testes PHPUnit duplicados removidos — 2026-11-30
As 4 regras, o resumo e a demonstração viraram 45 cenários. Os testes unitários das regras saíram do PHPUnit. **Por quê:** um lugar só para cada regra; o cenário cobre os mesmos limites e é legível pelo negócio.

### 9. PHP 8.4.0 mantido por enquanto — 2026-11-30
As correções de segurança do Symfony 8 exigem PHP 8.4.1+. A atualização do PHP ficou para depois (o instalador não conseguiu trocar o `php.exe` com o servidor local rodando). **Pendente:** atualizar o PHP e rodar `composer update "symfony/*"`.

### 10. Resultados: foto dos alertas a cada importação — 2026-11-30
Cada importação grava a foto dos alertas em `fotos_alertas`, que nunca é apagada pela importação seguinte. Os resultados comparam as fotos com as vendas depois delas. Um alerta é o mesmo enquanto não aparece prova entre uma foto e a seguinte; com prova, vira "Resolvido" e, se aparece de novo depois, é um alerta novo. "Comprar agora" só conta as vendas a partir do dia em que o estoque da foto acabaria; margem que melhorou só porque o custo baixou não conta. A demonstração tem uma importação 7 dias antes, com casos plantados. **Por quê:** só mostrar ao cliente dinheiro que os dados provam.

### 11. Risco de vencimento pela validade típica da categoria — 2026-11-30
A perda por vencimento é a maior parte da quebra no varejo alimentar (Abras 2026), mas o ERP do mercadinho quase nunca tem validade por lote. O alerta usa uma validade típica por categoria (`config/mercado.php`), entra no total de dinheiro parado e não aparece se o produto já está em "Possível falta na gôndola". Ainda fica fora dos resultados. Por enquanto só Laticínios (20 dias) está configurado: categorias com validade menor que a cobertura mínima de "Comprar agora" (7 dias) fariam os dois alertas se contradizerem. **Pendente:** "Comprar agora" respeitar a validade; depois, padaria, hortifrúti e açougue. **Por quê:** avisar cedo, quando um desconto pequeno ainda resolve.

### 12. Demonstração publicada no Render (plano grátis) — 2026-12-01
Para mostrar no celular, a demonstração roda no Render a partir do `render.yaml` + `Dockerfile` do repositório. O Docker serve só para hospedar; no dia a dia o projeto continua sem ele. O disco do plano grátis é apagado a cada início: o banco é recriado e o mercado fictício é carregado de novo (`docker/iniciar.sh`). Sem autenticação: **nunca** publicar dados de um cliente de verdade lá. **Por quê:** o único plano gratuito sem prazo e sem cartão que roda Laravel; em troca, a primeira visita depois de 15 minutos parado demora cerca de 1 minuto.

### 13. Cálculos guardados por importação e telas guardadas no celular — 2026-12-07
No plano grátis cada tela levava 3–4 s (recalculava todos os alertas) e a primeira visita ~30 s (servidor acordando). Alertas e resultados ficam no cache do Laravel até a próxima importação (ou mudança em `config/mercado.php`). Em produção, `public/sw.js` guarda as telas no celular: abrem na hora com a última versão e atualizam em segundo plano. **Por quê:** a demonstração precisa abrir rápido na frente do cliente; os dados só mudam a cada importação.
