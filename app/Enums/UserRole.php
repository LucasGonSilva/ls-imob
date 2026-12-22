<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'gerente';
    case Broker = 'corretor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Manager => 'Gerente',
            self::Broker => 'Corretor',
        };
    }

    public function assignableInBrokerForm(): bool
    {
        return $this !== self::Admin;
    }
}
