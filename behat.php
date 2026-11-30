<?php

use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;

// Cenários BDD: features/*.feature (Gherkin em português).
// Contextos (o código por trás de cada frase): features/bootstrap/.
return (new Config)
    ->withProfile(
        (new Profile('default'))
            ->withSuite(
                (new Suite('default'))
                    ->withPaths('%paths.base%/features')
                    ->withContexts(MercadoContext::class)
            )
    );
