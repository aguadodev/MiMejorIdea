<?php

namespace App\Enum;

/**
 * Tipo de plato de una receta.
 */
enum RecetaTipo: string
{
    case DESAYUNO = 'desayuno';
    case APERITIVO = 'aperitivo';
    case ENTRANTE = 'entrante';
    case PRINCIPAL = 'principal';
    case GUARNICION = 'guarnicion';
    case POSTRE = 'postre';
    case MERIENDA = 'merienda';
    case SALSA = 'salsa';
    case PAN = 'pan';
    case BEBIDA = 'bebida';

    public function label(): string
    {
        return match ($this) {
            self::DESAYUNO => 'Desayuno',
            self::APERITIVO => 'Aperitivo',
            self::ENTRANTE => 'Entrante / primero',
            self::PRINCIPAL => 'Plato principal',
            self::GUARNICION => 'Guarnición',
            self::POSTRE => 'Postre',
            self::MERIENDA => 'Merienda / repostería',
            self::SALSA => 'Salsa o base',
            self::PAN => 'Pan y masas',
            self::BEBIDA => 'Bebida',
        };
    }
}
