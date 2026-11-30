<?php

namespace App\Resultados;

use App\Alertas\Natureza;
use App\Alertas\TipoAlerta;

/** Um alerta que saiu da lista: "Resolvido" (com valor) ou "Saiu sem prova" (sem valor). */
final readonly class Resultado
{
    public const RESOLVIDO = 'resolvido';

    public const SEM_PROVA = 'sem_prova';

    /** @param array<string, mixed> $dados  números usados no texto do cartão */
    public function __construct(
        public TipoAlerta $tipo,
        public string $codigo,
        public string $produto,
        public string $situacao,
        public ?int $valorCentavos,
        public array $dados,
    ) {}

    public function resolvido(): bool
    {
        return $this->situacao === self::RESOLVIDO;
    }

    public function natureza(): Natureza
    {
        return $this->tipo->natureza();
    }
}
