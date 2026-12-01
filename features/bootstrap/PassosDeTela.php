<?php

use App\Alertas\TipoAlerta;
use App\Models\Produto;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;

/** Frases "Quando" (abrir telas) e "Então" (o que o dono vê). */
trait PassosDeTela
{
    private string $html = '';

    private string $tela = '';

    #[When('eu abro o resumo')]
    public function euAbroOResumo(): void
    {
        $this->abrir('/');
    }

    #[When('eu abro os resultados')]
    public function euAbroOsResultados(): void
    {
        $this->abrir('/resultados');
    }

    #[Then('/^"([^"]+)" está como "([^"]+)"$/')]
    public function estaComo(string $produto, string $situacao): void
    {
        $this->oCartaoDiz($produto, $situacao);
    }

    #[When('/^eu abro a lista "([^"]+)"$/')]
    public function euAbroALista(string $titulo): void
    {
        foreach (TipoAlerta::cases() as $tipo) {
            if ($tipo->titulo() === $titulo) {
                $this->abrir('/alertas/'.$tipo->value);

                return;
            }
        }

        $listas = implode(', ', array_map(fn ($t) => $t->titulo(), TipoAlerta::cases()));
        throw new RuntimeException("Não existe a lista \"{$titulo}\". Listas: {$listas}.");
    }

    #[Then('vejo o aviso :texto')]
    public function vejoOAviso(string $texto): void
    {
        $this->confere(str_contains($this->tela, $texto), "Não encontrei \"{$texto}\" na tela.");
    }

    #[Then('não vejo o aviso :texto')]
    public function naoVejoOAviso(string $texto): void
    {
        $this->confere(! str_contains($this->tela, $texto), "\"{$texto}\" aparece na tela, mas não deveria.");
    }

    #[Then('/^vejo (?:a ação )?"([^"]+)" valendo "([^"]+)"$/')]
    public function vejoValendo(string $produto, string $valor): void
    {
        $cartao = $this->cartaoObrigatorio($produto);
        $this->confere(str_contains($cartao, $valor), "\"{$produto}\" aparece, mas sem \"{$valor}\". Cartão: \"".mb_substr($cartao, 0, 160).'…"');
    }

    #[Then('/^"([^"]+)" aparece$/')]
    public function aparece(string $produto): void
    {
        $this->cartaoObrigatorio($produto);
    }

    #[Then('/^"([^"]+)" não aparece$/')]
    public function naoAparece(string $produto): void
    {
        $this->confere($this->cartao($produto) === null, "\"{$produto}\" aparece, mas não deveria.");
    }

    #[Then('/^o cartão de "([^"]+)" diz "([^"]+)"$/')]
    public function oCartaoDiz(string $produto, string $texto): void
    {
        $cartao = $this->cartaoObrigatorio($produto);
        $this->confere(str_contains($cartao, $texto), "O cartão de \"{$produto}\" não diz \"{$texto}\". Cartão: \"{$cartao}\"");
    }

    #[Then('/^o cartão de "([^"]+)" não diz "([^"]+)"$/')]
    public function oCartaoNaoDiz(string $produto, string $texto): void
    {
        $cartao = $this->cartaoObrigatorio($produto);
        $this->confere(! str_contains($cartao, $texto), "O cartão de \"{$produto}\" diz \"{$texto}\", mas não deveria.");
    }

    #[Then('/^a lista mostra "([^"]+)" antes de "([^"]+)"$/')]
    public function aListaMostraAntesDe(string $primeiro, string $segundo): void
    {
        $this->confere($this->posicao($primeiro) < $this->posicao($segundo), "\"{$segundo}\" aparece antes de \"{$primeiro}\".");
    }

    #[Then('o resumo mostra, nesta ordem:')]
    public function oResumoMostraNestaOrdem(TableNode $tabela): void
    {
        $linhas = $tabela->getHash();
        $quantos = substr_count($this->html, '<article id="produto-');
        $this->confere($quantos === count($linhas), "O resumo mostra {$quantos} ações, esperava ".count($linhas).'.');

        $anterior = -1;
        foreach ($linhas as $linha) {
            $this->vejoValendo($linha['produto'], $linha['valor']);
            $posicao = $this->posicao($linha['produto']);
            $this->confere($posicao > $anterior, "\"{$linha['produto']}\" está fora de ordem.");
            $anterior = $posicao;
        }
    }

    #[Then('/^o total de "([^"]+)" é "([^"]+)"$/')]
    public function oTotalDe(string $natureza, string $valor): void
    {
        $total = $this->total($natureza);
        $this->confere($total === $valor, "Total de \"{$natureza}\": esperava {$valor}, veio ".($total ?? 'nada').'.');
    }

    #[Then('/^o total de "([^"]+)" passa de "R\$ ([\d.,]+)"$/')]
    public function oTotalPassaDe(string $natureza, string $minimo): void
    {
        $total = $this->total($natureza);
        $paraNumero = fn (string $reais) => (float) str_replace(',', '.', str_replace(['R$ ', '.'], '', $reais));
        $this->confere($total !== null && $paraNumero($total) > $paraNumero($minimo),
            "Total de \"{$natureza}\": esperava mais de R\$ {$minimo}, veio ".($total ?? 'nada').'.');
    }

    /** Valor ("R$ 1.024,03") do total de uma natureza, procurado depois do título "Total de cada tipo". */
    private function total(string $natureza): ?string
    {
        $totais = mb_substr($this->tela, (int) mb_strpos($this->tela, 'Total de cada tipo'));
        preg_match('/'.preg_quote($natureza, '/').' (R\$ [\d.,]+)/u', $totais, $achado);

        return $achado[1] ?? null;
    }

    #[Then('o texto para o WhatsApp contém:')]
    public function oTextoParaOWhatsappContem(PyStringNode $esperado): void
    {
        preg_match('#<textarea id="texto-whatsapp"[^>]*>(.*?)</textarea>#s', $this->html, $achado);
        $texto = html_entity_decode($achado[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach ($esperado->getStrings() as $linha) {
            $linha = trim($linha);
            if ($linha !== '') {
                $this->confere(str_contains($texto, $linha), "O texto do WhatsApp não tem a linha: {$linha}");
            }
        }
    }

    private function abrir(string $url): void
    {
        $this->carregarDadosDoCenario();
        $resposta = $this->get($url);
        $this->confere($resposta->getStatusCode() === 200, "{$url} respondeu {$resposta->getStatusCode()}.");
        $this->html = $resposta->getContent();
        $this->tela = $this->textoVisivel($this->html);
    }

    /** Texto do cartão do produto na tela aberta, ou null se ele não está lá. */
    private function cartao(string $produto): ?string
    {
        $codigo = Produto::where('nome', $produto)->value('codigo');
        $this->confere($codigo !== null, "O produto \"{$produto}\" não existe nos dados do cenário.");

        $padrao = '#<article id="produto-'.preg_quote($codigo, '#').'".*?</article>#s';

        return preg_match($padrao, $this->html, $achado) ? $this->textoVisivel($achado[0]) : null;
    }

    private function cartaoObrigatorio(string $produto): string
    {
        $cartao = $this->cartao($produto);
        $this->confere($cartao !== null, "\"{$produto}\" não aparece na tela.");

        return $cartao;
    }

    private function posicao(string $produto): int
    {
        $codigo = Produto::where('nome', $produto)->value('codigo');
        $posicao = strpos($this->html, '<article id="produto-'.$codigo.'"');
        $this->confere($posicao !== false, "\"{$produto}\" não aparece na tela.");

        return $posicao;
    }
}
