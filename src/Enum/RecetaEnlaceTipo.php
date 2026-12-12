<?php

namespace App\Enum;

enum RecetaEnlaceTipo: string
{
    case RECETA = 'receta';
    case VIDEO = 'video';
    case OTRO = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::RECETA => 'Receta original',
            self::VIDEO => 'Vídeo',
            self::OTRO => 'Otro',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::RECETA => 'fas fa-book-open',
            self::VIDEO => 'fab fa-youtube',
            self::OTRO => 'fas fa-link',
        };
    }
}
