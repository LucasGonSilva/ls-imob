<?php

namespace App\Enums;

enum NegotiationStage: string
{
    case New = 'novo';
    case InService = 'em_atendimento';
    case VisitScheduled = 'visita_agendada';
    case Negotiating = 'em_negociacao';
    case Closed = 'fechado';
    case Lost = 'perdido';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo interessado',
            self::InService => 'Em atendimento',
            self::VisitScheduled => 'Visita agendada',
            self::Negotiating => 'Em negociação',
            self::Closed => 'Fechado',
            self::Lost => 'Perdido',
        };
    }

    public function closes(): bool
    {
        return $this === self::Closed || $this === self::Lost;
    }
}
