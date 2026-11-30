# Roteiro BDD: como levar uma nova demanda do pedido ao código

BDD (Behavior-Driven Development) = **combinar o comportamento em exemplos antes de programar**.
Os exemplos ficam em `features/*.feature`, escritos em português que o dono do mercado entende, e rodam como teste.
Se alguém mudar a regra e esquecer o cenário, o teste quebra: a documentação nunca mente.

## O ciclo (5 passos)

```
1. Pedido  →  2. Cenários  →  3. Aprovação  →  4. Código  →  5. Verde + commit
   (você)      (Claude)        (você)          (Claude)       (os dois)
```

### 1. Faça o pedido em linguagem de negócio
Diga **o problema e para quem**, não a solução técnica. Modelo para colar no Claude:

```
/bdd Nova demanda: <o que o dono do mercado precisa>.
Por quê: <qual dinheiro ou tempo ele ganha>.
Exemplo real: <um caso concreto com números, se tiver>.
```

Exemplo: *"/bdd Nova demanda: mostrar quanto o mercado recuperou depois de resolver um alerta.
Por quê: provar ao cliente que os ajustes valeram. Exemplo: o leite voltou a vender 70 unidades depois que reabasteci a gôndola."*

### 2. O Claude escreve os cenários (e só eles)
Ele lê o `docs/glossario.md` e os `.feature` da área, faz perguntas de negócio e entrega um `.feature` com:
- **o caminho feliz** (o caso que o dono espera);
- **os limites** (29 × 30 dias, 15% × 14,9%) num `Esquema do Cenário` com tabela;
- **o que não pode acontecer** (ex.: alerta que some sem prova não conta dinheiro).

### 3. Você revisa o texto — é o passo mais importante
Leia como se fosse o dono do mercado. Pergunte-se:
- Os números fazem sentido? Eu conseguiria conferir na mão?
- Falta algum caso que acontece na vida real (estoque negativo, produto novo, custo em branco)?
- Tem palavra técnica que o dono não entenderia?

Peça ajustes até concordar. Aprovado: commit `cenários: <assunto>`.
**Mudar um cenário custa minutos; mudar código pronto custa horas.**

### 4. O Claude implementa
Roda `composer bdd`: os cenários novos falham (vermelho), porque o código ainda não existe.
Ele escreve o código até ficarem verdes, sem mudar o texto aprovado. Se precisar mudar, volta ao passo 3.

### 5. Tudo verde e commit
`composer test` (PHPUnit + cenários) verde. Termo novo vai para o glossário, decisão nova para `docs/decisoes.md`.
Commit `implementa: <assunto>`.

## Como ler um cenário

```gherkin
# language: pt                                  ← Gherkin em português
Funcionalidade: Dinheiro parado                  ← o assunto
  Para não deixar dinheiro empatado              ← por quê (valor para o negócio)
  Como dono do mercado                           ← para quem
  Quero saber quais produtos não vendem          ← o quê

  Regra: tem estoque e não vende há 30 dias      ← a regra em uma linha

  Contexto:                                      ← vale para todos os cenários do arquivo
    Dado que hoje é 27/11/2026

  Esquema do Cenário: há quantos dias não vende  ← o mesmo cenário com vários exemplos
    Dado o produto "Panetone 400g" com preço R$ 24,90, custo R$ 14,00 e estoque 48
    E a última venda dele foi há <dias> dias    ← <dias> vem da tabela
    Quando eu abro a lista "Dinheiro parado"     ← a ação
    Então "Panetone 400g" <resultado>            ← o que deve acontecer

    Exemplos:
      | dias | resultado   |
      | 29   | não aparece |
      | 30   | aparece     |
```

- **Dado** = a situação (os dados do mercado). **Quando** = o que o dono faz. **Então** = o que ele vê.
- "ele" sempre é o último produto citado. Produto sem "foi cadastrado há" existe há 89 dias.

## Frases que já existem

Reaproveite antes de inventar frase nova. Para listar todas:

```bash
php vendor/bin/behat -dl
```

Algumas aparecem como expressão regular (ex.: `R\$ ([\d.,]+)` = um valor como `R$ 5,49`).
O jeito mais fácil de aprender é copiar um cenário parecido de `features/alertas/`.

## Comandos

| Comando | Para quê |
|---|---|
| `composer bdd` | roda só os cenários |
| `composer test` | roda PHPUnit + cenários |
| `php vendor/bin/behat features/alertas/dinheiro-parado.feature` | roda um arquivo |
| `php vendor/bin/behat features/resumo.feature:12` | roda um cenário (pela linha) |

## Onde fica cada coisa

| O quê | Onde |
|---|---|
| Comportamento (o que o sistema faz) | `features/*.feature` |
| Código por trás das frases | `features/bootstrap/` (`PassosDeDados`, `PassosDeTela`) |
| Termos do negócio | `docs/glossario.md` |
| Decisões e porquês | `docs/decisoes.md` |
| Testes técnicos (formatação, importador, gerador) | `tests/` (PHPUnit) |
