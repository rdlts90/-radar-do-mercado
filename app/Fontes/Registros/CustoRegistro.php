<?php

namespace App\Fontes\Registros;

final readonly class CustoRegistro
{
    public function __construct(
        public string $data, // Y-m-d
        public string $codigo,
        public int $custoCentavos,
    ) {}
}
