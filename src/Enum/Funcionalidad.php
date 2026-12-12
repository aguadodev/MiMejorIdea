<?php

namespace App\Enum;

/**
 * Funcionalidades de la aplicación que cada usuario activa en «Mis intereses»
 * del panel de control. Las activadas aparecen en el menú lateral y tienen su
 * bloque en el panel. Activar no da permisos: solo organiza lo que se ve.
 */
enum Funcionalidad: string
{
    case COCINA = 'cocina';
    case CANCIONERO = 'cancionero';
    case COCHE = 'coche';

    public function label(): string
    {
        return match ($this) {
            self::COCINA => 'Cocina',
            self::CANCIONERO => 'Cancionero',
            self::COCHE => 'Coche compartido',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::COCINA => 'Recetas con ingredientes y cantidades, vista de cocina y, más adelante, menús semanales y lista de la compra.',
            self::CANCIONERO => 'Temas musicales con acordes, partituras, enlaces y vista de atril.',
            self::COCHE => 'Comparte tus viajes en coche o busca plaza en los de otros.',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::COCINA => 'fas fa-blender',
            self::CANCIONERO => 'fas fa-music',
            self::COCHE => 'fas fa-car',
        };
    }
}
