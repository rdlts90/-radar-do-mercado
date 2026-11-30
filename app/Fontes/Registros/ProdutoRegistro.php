<?php

namespace App\Fontes\Registros;

final readonly class ProdutoRegistro
{
    public function __construct(
        public string $codigo,
        public string $nome,
        public string $categoria,
        public int $precoCentavos,
        public ?int $custoCentavos,
        public float $estoque,
    ) {}
}
