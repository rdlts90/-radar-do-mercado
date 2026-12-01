# Radar do Mercado

Sistema complementar para mercadinhos: lê dados do ERP do mercado e mostra, em linguagem simples, onde o dono está perdendo dinheiro.

## Regra inegociável
**O sistema nunca escreve no ERP do cliente.** Só lê (CSV ou adaptador) e grava no próprio SQLite.

## Como trabalhamos: BDD
- A especificação são os cenários em `features/*.feature` (Gherkin em português). Eles rodam como teste.
- Mudança de comportamento: use a skill `bdd` (cenário → aprovação do usuário → código → testes).
- Termos em `docs/glossario.md`; decisões em `docs/decisoes.md`; guia para humanos em `docs/roteiro-bdd.md`.

## Comandos
```bash
composer install && npm install && npm run build   # dependências e CSS
php artisan migrate                 # cria as tabelas
php artisan mercado:demo            # carrega o mercado fictício (apaga os dados atuais)
composer test                       # PHPUnit + cenários BDD
composer bdd                        # só os cenários (Behat)
composer run dev                    # servidor + Vite (http://localhost:8000)
```
No Windows, o PHP fica em `%USERPROFILE%\.config\herd-lite\bin`.

## Estrutura
- `features/` — cenários (`alertas/`, `resumo`, `resultados`, `demonstracao`); `features/bootstrap/` — `MercadoContext` = `ContextoLaravel` + traits de frases.
- `app/Fontes/` — `FonteDeDados` (interface) e adaptadores (`FonteFicticia`, `FonteCsv`…), retornando DTOs de `Registros/`.
- `app/Importacao/Importador.php` — copia qualquer `FonteDeDados` para o SQLite (substitui tudo, em transação).
- `app/Alertas/` — regras (`Regras/`), curva ABC, `MotorDeAlertas`, `Resumo`: classes puras. Só `CarregaAnalise` lê o banco.
- `app/Resultados/` — `FotoDosAlertas` (gravada a cada importação), `CalculaResultados` (pura) e `CarregaResultados` (lê o banco).
- `app/Apresentacao/` — `TextoDoAlerta` / `TextoDoResultado` (frases de `lang/pt_BR/`, WhatsApp) e `Formata` (R$, %, dias).
- `app/Http/Controllers/PainelController.php` + `resources/views/` — telas Blade/Tailwind.
- `config/mercado.php` — limites dos alertas e dados da demonstração.
- `FonteFicticia::CASOS` — produtos plantados para cada alerta.
- `Dockerfile`, `docker/iniciar.sh`, `render.yaml` — só para publicar a demonstração no Render (push na `main` = deploy).

## Convenções
- Código, tabelas, cenários e textos em português do Brasil; telas pensadas primeiro para celular.
- Dinheiro sempre em centavos (`int`); quantidade e estoque em `float` (aceita kg).
- Datas de cálculo vêm da `data_referencia` da última importação, nunca de `now()`.
- Nada de dado de cliente (nome, CPF).
- Solução mais simples primeiro; não adicionar funcionalidade sem pedir.
- Commits pequenos: `cenários: …` antes, `implementa: …` depois.
