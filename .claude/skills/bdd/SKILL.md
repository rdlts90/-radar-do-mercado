---
name: bdd
description: Roteiro para criar ou mudar um comportamento do Radar do Mercado com BDD (cenário Gherkin em português antes do código). Use em toda funcionalidade nova, mudança de regra de negócio ou correção de comportamento visível ao dono do mercado.
---

# Roteiro BDD do Radar do Mercado

Regra: **nenhum código de produção antes de o usuário aprovar o texto dos cenários.**

## 1. Entender (lendo pouco)
- Leia `docs/glossario.md` e só os `.feature` da área afetada. Não varra o projeto inteiro.
- Confira `docs/decisoes.md` se a mudança mexe em algo já decidido.
- Dúvida de negócio vira pergunta ao usuário, com uma resposta padrão sugerida.

## 2. Escrever os cenários
- Arquivo em `features/` (subpasta por área quando crescer), sempre começando com `# language: pt`.
- Palavras-chave: `Funcionalidade`, `Regra`, `Contexto`, `Cenário`, `Esquema do Cenário` + `Exemplos`, `Dado`, `Quando`, `Então`, `E`, `Mas`.
- Linguagem do dono do mercado, termos do glossário, valores concretos em R$ e datas (`27/11/2026`).
- Um comportamento por cenário. Limites (29 × 30 dias, 15% × 14,9%) em `Esquema do Cenário` com tabela.
- Inclua o caminho feliz, os limites e o que **não** deve acontecer.
- Mostre o texto ao usuário e **pare** para aprovação. Depois: commit `cenários: <assunto>`.

## 3. Implementar
- Antes de criar frase nova, veja as existentes: `php vendor/bin/behat -dl`.
- `composer bdd` mostra os passos que ainda não existem (snippets). Escreva-os em `features/bootstrap/`:
  - um único contexto (`MercadoContext`) composto por traits por assunto (`PassosDeDados`, `PassosDeTela`…); assunto novo = trait novo;
  - `ContextoLaravel` sobe um Laravel novo por cenário com SQLite em memória;
  - falhas com `$this->confere(...)`, mensagem curta, sem despejar HTML.
- Regra de negócio fina: monte os dados com as frases de `PassosDeDados` (viram uma `FonteDoCenario`). Mercado fictício só para resumo e demonstração.
- Antes de dar por pronto, faça um teste de mutação rápido: mude um limite e confirme que algum cenário falha.
- Código de produção segue o `CLAUDE.md` (regras puras em `app/Alertas`, textos em `lang/pt_BR`).
- PHPUnit só para o que é técnico; não duplique o que o cenário já cobre.

## 4. Fechar
- `composer test` (PHPUnit + Behat) verde e `vendor/bin/pint` limpo.
- Termo novo → `docs/glossario.md`. Decisão nova → `docs/decisoes.md`.
- Commit `implementa: <assunto>`. Relate em poucas linhas: o que mudou, resultado dos testes e como ver funcionando.
