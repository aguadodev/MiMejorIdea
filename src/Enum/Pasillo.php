<?php

namespace App\Enum;

/**
 * Pasillo o sección del supermercado. La lista de la compra se agrupa por
 * pasillo en este orden (un recorrido típico de la tienda); lo que no tiene
 * pasillo sale al final, en «Otros».
 */
enum Pasillo: string
{
    case FRUTERIA = 'fruteria';
    case PANADERIA = 'panaderia';
    case CARNICERIA = 'carniceria';
    case PESCADERIA = 'pescaderia';
    case CHARCUTERIA = 'charcuteria';
    case LACTEOS = 'lacteos';
    case DESPENSA = 'despensa';
    case CONGELADOS = 'congelados';
    case BEBIDAS = 'bebidas';
    case DROGUERIA = 'drogueria';

    public const OTROS = 'Otros';

    public function label(): string
    {
        return match ($this) {
            self::FRUTERIA => 'Frutas y verduras',
            self::PANADERIA => 'Panadería',
            self::CARNICERIA => 'Carne',
            self::PESCADERIA => 'Pescado',
            self::CHARCUTERIA => 'Charcutería y quesos',
            self::LACTEOS => 'Lácteos y huevos',
            self::DESPENSA => 'Despensa',
            self::CONGELADOS => 'Congelados',
            self::BEBIDAS => 'Bebidas',
            self::DROGUERIA => 'Droguería y limpieza',
        };
    }

    public function orden(): int
    {
        return array_search($this, self::cases(), true);
    }
}
