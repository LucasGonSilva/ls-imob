<?php

namespace App\Enums;

enum PropertyAvailability: string
{
    case Available = 'disponivel';
    case Sold = 'vendido';
    case Rented = 'alugado';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::Sold => 'Vendido',
            self::Rented => 'Alugado',
        };
    }
}
