<?php

/**
 * Contexto único dos cenários: um Laravel por cenário (ContextoLaravel)
 * + frases de dados (PassosDeDados) + frases de tela (PassosDeTela).
 * Frase nova entra no trait do assunto; assunto novo vira um trait novo aqui.
 */
class MercadoContext extends ContextoLaravel
{
    use PassosDeDados;
    use PassosDeTela;
}
