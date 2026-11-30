<?php

namespace App\Fontes\Registros;

final readonly class VendaRegistro
{
    public function __construct(
        public string $data, // Y-m-d
        public string $codigo,
        public float $quantidade,
        public int $precoUnitarioCentavos,
    ) {}
}
