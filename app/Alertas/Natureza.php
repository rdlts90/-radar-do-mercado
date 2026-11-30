<?php

namespace App\Alertas;

/** O tipo de dinheiro em jogo. Valores de naturezas diferentes nunca são somados. */
enum Natureza: string
{
    case VendaEmRisco = 'venda_em_risco';
    case DinheiroParado = 'dinheiro_parado';
    case Margem = 'margem';

    public function rotulo(): string
    {
        return match ($this) {
            self::VendaEmRisco => 'Venda em risco',
            self::DinheiroParado => 'Dinheiro parado',
            self::Margem => 'Margem',
        };
    }
}
