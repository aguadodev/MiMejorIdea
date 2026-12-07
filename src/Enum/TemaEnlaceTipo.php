<?php

namespace App\Enum;

enum TemaEnlaceTipo: string
{
    case VIDEO = 'video';
    case ACORDES = 'acordes';
    case PARTITURA = 'partitura';
    case TABLATURA = 'tablatura';
    case AUDIO = 'audio';
    case OTRO = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::VIDEO => 'Vídeo',
            self::ACORDES => 'Acordes',
            self::PARTITURA => 'Partitura',
            self::TABLATURA => 'Tablatura',
            self::AUDIO => 'Audio',
            self::OTRO => 'Otro',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::VIDEO => 'fab fa-youtube',
            self::ACORDES => 'fas fa-guitar',
            self::PARTITURA => 'fas fa-music',
            self::TABLATURA => 'fas fa-stream',
            self::AUDIO => 'fas fa-headphones',
            self::OTRO => 'fas fa-link',
        };
    }
}
