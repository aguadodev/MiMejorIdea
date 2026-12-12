<?php

namespace App\Enum;

/**
 * Unidad de medida de un ingrediente en una receta.
 */
enum Unidad: string
{
    case GRAMO = 'g';
    case KILO = 'kg';
    case MILILITRO = 'ml';
    case LITRO = 'l';
    case UNIDAD = 'ud';
    case CUCHARADA = 'cda';
    case CUCHARADITA = 'cdta';
    case TAZA = 'taza';
    case VASO = 'vaso';
    case DIENTE = 'diente';
    case LATA = 'lata';
    case PAQUETE = 'paquete';
    case PIZCA = 'pizca';
    case PUNADO = 'punado';

    public function label(): string
    {
        return match ($this) {
            self::GRAMO => 'g',
            self::KILO => 'kg',
            self::MILILITRO => 'ml',
            self::LITRO => 'l',
            self::UNIDAD => 'unidad(es)',
            self::CUCHARADA => 'cucharada(s)',
            self::CUCHARADITA => 'cucharadita(s)',
            self::TAZA => 'taza(s)',
            self::VASO => 'vaso(s)',
            self::DIENTE => 'diente(s)',
            self::LATA => 'lata(s)',
            self::PAQUETE => 'paquete(s)',
            self::PIZCA => 'pizca(s)',
            self::PUNADO => 'puñado(s)',
        };
    }

    /** Abreviatura para mostrar junto a la cantidad ("200 g", "2 cdas"). */
    public function abreviatura(float $cantidad = 1): string
    {
        $plural = abs($cantidad - 1) > 0.0001;

        return match ($this) {
            self::GRAMO, self::KILO, self::MILILITRO, self::LITRO => $this->value,
            self::UNIDAD => $plural ? 'uds' : 'ud',
            self::CUCHARADA => $plural ? 'cdas' : 'cda',
            self::CUCHARADITA => $plural ? 'cdtas' : 'cdta',
            self::TAZA => $plural ? 'tazas' : 'taza',
            self::VASO => $plural ? 'vasos' : 'vaso',
            self::DIENTE => $plural ? 'dientes' : 'diente',
            self::LATA => $plural ? 'latas' : 'lata',
            self::PAQUETE => $plural ? 'paquetes' : 'paquete',
            self::PIZCA => $plural ? 'pizcas' : 'pizca',
            self::PUNADO => $plural ? 'puñados' : 'puñado',
        };
    }
}
