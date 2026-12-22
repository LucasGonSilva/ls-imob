<?php

namespace App\Enums;

enum PropertyPurpose: string
{
    case Sale = 'venda';
    case Rent = 'aluguel';
    case SaleAndRent = 'venda_aluguel';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Venda',
            self::Rent => 'Aluguel',
            self::SaleAndRent => 'Venda e aluguel',
        };
    }

    public function acceptsSale(): bool
    {
        return $this !== self::Rent;
    }

    public function acceptsRent(): bool
    {
        return $this !== self::Sale;
    }
}
