<?php

namespace App\Apresentacao;

/** Números no jeito brasileiro: R$ 1.109,03 · 2,5 · 10,6% · 3 dias. */
final class Formata
{
    public static function reais(?int $centavos): string
    {
        if ($centavos === null) {
            return '—';
        }

        return 'R$ '.number_format($centavos / 100, 2, ',', '.');
    }

    /** Até 1 casa decimal, sem zeros sobrando: 101 · 2,5 · 0,8. */
    public static function numero(float $numero): string
    {
        $texto = number_format($numero, 1, ',', '.');

        return str_ends_with($texto, ',0') ? substr($texto, 0, -2) : $texto;
    }

    public static function percentual(float $fracao): string
    {
        return self::numero(round($fracao * 100, 1)).'%';
    }

    public static function dias(float $dias): string
    {
        if ($dias > 0 && $dias < 1) {
            return 'menos de 1 dia';
        }

        return self::numero($dias).(round($dias, 1) == 1 ? ' dia' : ' dias');
    }
}
