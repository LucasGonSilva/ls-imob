<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Scheduled = 'agendada';
    case Completed = 'realizada';
    case Cancelled = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Completed => 'Realizada',
            self::Cancelled => 'Cancelada',
        };
    }
}
