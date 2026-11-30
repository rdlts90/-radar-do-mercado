<?php

namespace App\Alertas;

/**
 * Resultado de uma regra: só números. Os textos para o dono vêm de modelos fixos (etapa das telas).
 */
final readonly class Alerta
{
    /**
     * @param  int|null  $valorCentavos  null quando não dá para calcular (ex.: custo não cadastrado)
     * @param  array<string, mixed>  $dados  números usados no cálculo, para o "por que estou vendo isso"
     */
    public function __construct(
        public TipoAlerta $tipo,
        public string $codigo,
        public string $produto,
        public ?int $valorCentavos,
        public array $dados,
    ) {}

    public function natureza(): Natureza
    {
        return $this->tipo->natureza();
    }
}
