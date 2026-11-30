<?php

use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Illuminate\Support\Facades\Artisan;

/** Frases sobre carregar dados e olhar as telas. */
class PainelContext extends ContextoLaravel
{
    private string $tela = '';

    #[Given('que o mercado fictício foi carregado')]
    public function queOMercadoFicticioFoiCarregado(): void
    {
        Artisan::call('mercado:demo');
    }

    #[When('eu abro o resumo')]
    public function euAbroOResumo(): void
    {
        $resposta = $this->get('/');
        $this->confere($resposta->getStatusCode() === 200, "O resumo respondeu {$resposta->getStatusCode()}.");
        $this->tela = $this->textoVisivel($resposta->getContent());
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

    #[Then('vejo a ação :produto valendo :valor')]
    public function vejoAAcaoValendo(string $produto, string $valor): void
    {
        $inicio = mb_strpos($this->tela, $produto);
        $this->confere($inicio !== false, "Não encontrei a ação \"{$produto}\" na tela.");

        // O valor tem de aparecer logo depois do nome, no mesmo cartão.
        $cartao = mb_substr($this->tela, $inicio, 120);
        $this->confere(str_contains($cartao, $valor), "\"{$produto}\" aparece, mas sem \"{$valor}\". Na tela: \"{$cartao}…\"");
    }
}
