<?php

namespace App\Support;

use App\Models\Property;

class WhatsAppLink
{
    public function general(): ?string
    {
        return $this->url('Olá, Sidney. Vi o site e quero conversar sobre um imóvel.');
    }

    public function forProperty(Property $property): ?string
    {
        $text = 'Olá, Sidney. Tenho interesse no imóvel '.$property->code.' — '.$property->title.'. '.route('public.properties.show', ['property' => $property->slug]);

        return $this->url($text);
    }

    public function direct(?string $number): ?string
    {
        $digits = $this->digits($number);

        return $digits === null ? null : 'https://wa.me/'.$digits;
    }

    private function url(string $text): ?string
    {
        $digits = $this->digits(is_string(config('site.whatsapp')) ? config('site.whatsapp') : null);

        if ($digits === null) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    private function digits(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number) ?? '';

        if ($digits === '') {
            return null;
        }

        if (! str_starts_with($digits, '55') && strlen($digits) <= 11) {
            $digits = '55'.$digits;
        }

        return $digits;
    }
}
