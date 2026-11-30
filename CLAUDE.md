# Radar do Mercado

Sistema complementar para mercadinhos: lê dados do ERP do mercado e mostra, em linguagem simples, onde o dono está perdendo dinheiro.

## Regra inegociável
**O sistema nunca escreve no ERP do cliente.** Só lê (CSV ou adaptador) e grava no próprio SQLite.

## Comandos
```bash
composer install && npm install     # dependências
php artisan migrate                 # cria as tabelas
php artisan mercado:demo            # carrega o mercado fictício (apaga os dados atuais)
php artisan test                    # testes
composer run dev                    # servidor + Vite (http://localhost:8000)
```
No Windows, o PHP fica em `%USERPROFILE%\.config\herd-lite\bin`.

## Estrutura
- `app/Fontes/` — entrada de dados. `FonteDeDados` é a interface; cada ERP vira um adaptador (`FonteFicticia`, `FonteCsv`…). Retornam DTOs de `Registros/`.
- `app/Importacao/Importador.php` — copia qualquer `FonteDeDados` para o SQLite (substitui tudo, em transação).
- `app/Alertas/` — regras dos alertas (`Regras/`), curva ABC, `MotorDeAlertas` e `Resumo`: classes puras, sem banco e sem tela. Só `CarregaAnalise` lê o banco e monta os `ProdutoAnalise`.
- `app/Apresentacao/` — `TextoDoAlerta` (frases a partir de `lang/pt_BR/alertas.php`, texto do WhatsApp) e `Formata` (R$, %, dias).
- `app/Http/Controllers/PainelController.php` + `resources/views/` — telas Blade/Tailwind (resumo, lista por tipo, cartão em `components/`).
- `config/mercado.php` — limites dos alertas e dados da demonstração.
- `FonteFicticia::CASOS` — produtos plantados para cada alerta; os testes conferem por esses códigos.

## Convenções
- Código, tabelas e textos em português do Brasil; telas pensadas primeiro para celular.
- Dinheiro sempre em centavos (`int`); quantidade e estoque em `float` (aceita kg).
- Datas de cálculo vêm da `data_referencia` da última importação, nunca de `now()`.
- Nada de dado de cliente (nome, CPF).
- Solução mais simples primeiro; não adicionar funcionalidade sem pedir.
