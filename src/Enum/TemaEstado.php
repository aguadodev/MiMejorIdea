<?php

namespace App\Enum;

/**
 * Punto en el que está el usuario con el aprendizaje de un tema.
 */
enum TemaEstado: string
{
    case POR_APRENDER = 'por_aprender';
    case APRENDIENDO = 'aprendiendo';
    case DOMINADO = 'dominado';

    public function label(): string
    {
        return match ($this) {
            self::POR_APRENDER => 'Por aprender',
            self::APRENDIENDO => 'Aprendiendo',
            self::DOMINADO => 'Dominado',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::POR_APRENDER => 'secondary',
            self::APRENDIENDO => 'warning',
            self::DOMINADO => 'success',
        };
    }
}
