<?php

namespace App\Entity;

/**
 * Etiqueta libre que pertenece a un usuario (de temas, de recetas...).
 */
interface EtiquetaInterface
{
    public const MAX_LONGITUD = 50;

    public function getNombre(): ?string;
}
