<?php

namespace App\Enum;

/**
 * Quién puede ver un tema además de su propietario.
 *
 * De momento "compartido" significa visible (sólo lectura) para cualquier
 * usuario registrado. Cuando existan grupos se podrá añadir un caso GRUPO.
 */
enum TemaVisibilidad: string
{
    case PRIVADO = 'privado';
    case COMPARTIDO = 'compartido';

    public function label(): string
    {
        return match ($this) {
            self::PRIVADO => 'Privado (sólo yo)',
            self::COMPARTIDO => 'Compartido (usuarios registrados)',
        };
    }
}
