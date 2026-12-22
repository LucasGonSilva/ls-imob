<?php

namespace App\Enums;

enum PropertyCategory: string
{
    case House = 'casa';
    case Apartment = 'apartamento';
    case Land = 'terreno';
    case CountryHouse = 'chacara';
    case SmallFarm = 'sitio';
    case Farm = 'fazenda';
    case Office = 'sala_comercial';
    case Warehouse = 'galpao';
    case Other = 'outros';

    public function label(): string
    {
        return match ($this) {
            self::House => 'Casa',
            self::Apartment => 'Apartamento',
            self::Land => 'Terreno',
            self::CountryHouse => 'Chácara',
            self::SmallFarm => 'Sítio',
            self::Farm => 'Fazenda',
            self::Office => 'Sala comercial',
            self::Warehouse => 'Galpão',
            self::Other => 'Outros',
        };
    }

    /**
     * Campos que mudam conforme a categoria. A chave é o nome salvo em `details`.
     *
     * @return array<string, array{label: string, required: bool, type: string}>
     */
    public function detailFields(): array
    {
        return match ($this) {
            self::House, self::Apartment => $this->residenceFields(requiredRooms: true),
            self::CountryHouse, self::SmallFarm, self::Farm => [
                ...$this->residenceFields(requiredRooms: false),
                'total_area' => self::decimal('Área total (m²)', required: true),
            ],
            self::Land => [
                'total_area' => self::decimal('Área total (m²)', required: true),
            ],
            self::Office => [
                'bathrooms' => self::integer('Banheiros', required: false),
                'parking_spaces' => self::integer('Vagas de garagem', required: false),
                'total_area' => self::decimal('Área total (m²)', required: false),
                'built_area' => self::decimal('Área construída (m²)', required: false),
            ],
            self::Warehouse => [
                'parking_spaces' => self::integer('Vagas de garagem', required: false),
                'total_area' => self::decimal('Área total (m²)', required: false),
                'built_area' => self::decimal('Área construída (m²)', required: false),
            ],
            self::Other => $this->residenceFields(requiredRooms: false),
        };
    }

    /**
     * @return array<string, array{label: string, required: bool, type: string}>
     */
    private function residenceFields(bool $requiredRooms): array
    {
        return [
            'bedrooms' => self::integer('Quartos', $requiredRooms),
            'suites' => self::integer('Suítes', required: false),
            'bathrooms' => self::integer('Banheiros', $requiredRooms),
            'parking_spaces' => self::integer('Vagas de garagem', required: false),
            'total_area' => self::decimal('Área total (m²)', required: false),
            'built_area' => self::decimal('Área construída (m²)', required: false),
        ];
    }

    /**
     * @return array{label: string, required: bool, type: string}
     */
    private static function integer(string $label, bool $required): array
    {
        return ['label' => $label, 'required' => $required, 'type' => 'integer'];
    }

    /**
     * @return array{label: string, required: bool, type: string}
     */
    private static function decimal(string $label, bool $required): array
    {
        return ['label' => $label, 'required' => $required, 'type' => 'decimal'];
    }
}
