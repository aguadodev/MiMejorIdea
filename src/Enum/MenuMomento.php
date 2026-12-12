<?php

namespace App\Enum;

/**
 * Momento del día en el menú semanal, en el orden en que se muestran.
 */
enum MenuMomento: string
{
    case DESAYUNO = 'desayuno';
    case ALMUERZO = 'almuerzo';
    case COMIDA = 'comida';
    case MERIENDA = 'merienda';
    case CENA = 'cena';

    public function label(): string
    {
        return match ($this) {
            self::DESAYUNO => 'Desayuno',
            self::ALMUERZO => 'Almuerzo',
            self::COMIDA => 'Comida',
            self::MERIENDA => 'Merienda',
            self::CENA => 'Cena',
        };
    }

    public function orden(): int
    {
        return array_search($this, self::cases(), true);
    }
}
