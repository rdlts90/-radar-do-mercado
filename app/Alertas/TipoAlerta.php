<?php

namespace App\Alertas;

enum TipoAlerta: string
{
    case FaltaNaGondola = 'falta_na_gondola';
    case DinheiroParado = 'dinheiro_parado';
    case RiscoDeVencimento = 'risco_de_vencimento';
    case MargemCorroida = 'margem_corroida';
    case ComprarAgora = 'comprar_agora';

    public function natureza(): Natureza
    {
        return match ($this) {
            self::FaltaNaGondola, self::ComprarAgora => Natureza::VendaEmRisco,
            self::DinheiroParado, self::RiscoDeVencimento => Natureza::DinheiroParado,
            self::MargemCorroida => Natureza::Margem,
        };
    }

    public function titulo(): string
    {
        return match ($this) {
            self::FaltaNaGondola => 'Possível falta na gôndola',
            self::DinheiroParado => 'Dinheiro parado',
            self::RiscoDeVencimento => 'Risco de vencimento',
            self::MargemCorroida => 'Margem corroída',
            self::ComprarAgora => 'Comprar agora',
        };
    }
}
