<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Associate = 'associado';
    case Autonomous = 'autonomo';
    case Employee = 'clt';
    case Partner = 'parceiro';

    public function label(): string
    {
        return match ($this) {
            self::Associate => 'Associado',
            self::Autonomous => 'Autônomo',
            self::Employee => 'CLT',
            self::Partner => 'Parceiro',
        };
    }
}
