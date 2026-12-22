<?php

namespace App\Enums;

enum ContactOrigin: string
{
    case Site = 'site';
    case Phone = 'telefone';
    case WhatsApp = 'whatsapp';
    case Referral = 'indicacao';
    case Other = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Site => 'Site',
            self::Phone => 'Telefone',
            self::WhatsApp => 'WhatsApp',
            self::Referral => 'Indicação',
            self::Other => 'Outro',
        };
    }
}
