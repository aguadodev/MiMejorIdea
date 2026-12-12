<?php

namespace App\Enum;

/**
 * Quién puede ver un contenido (tema, receta...) además de su propietario,
 * siempre en sólo lectura.
 *
 * Las notas privadas (p. ej. "Otros datos" de un tema) sólo las ve el propietario.
 */
enum Visibilidad: string
{
    case PRIVADO = 'privado';
    /** Visible para cualquier usuario registrado. */
    case COMPARTIDO = 'compartido';
    /** Visible para todos, también sin registrarse (con el enlace de la ficha). */
    case PUBLICO = 'publico';

    public function label(): string
    {
        return match ($this) {
            self::PRIVADO => 'Privado (sólo yo)',
            self::COMPARTIDO => 'Usuarios registrados',
            self::PUBLICO => 'Todos (también sin registrarse)',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::PRIVADO => 'fas fa-lock',
            self::COMPARTIDO => 'fas fa-users',
            self::PUBLICO => 'fas fa-globe',
        };
    }

    /**
     * Visibilidades que pueden ver los usuarios registrados que no son propietarios.
     *
     * @return string[]
     */
    public static function visiblesParaRegistrados(): array
    {
        return [self::COMPARTIDO->value, self::PUBLICO->value];
    }
}
