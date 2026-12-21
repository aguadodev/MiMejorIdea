<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Enlace secreto de una etiqueta: quien lo tenga ve el listado de esa
 * etiqueta, pero solo los contenidos que ya podía ver (los públicos si no
 * tiene cuenta). Ver doc/ETIQUETAS.md.
 */
trait EtiquetaCompartibleTrait
{
    /** 32 caracteres hexadecimales; null si no está compartida. */
    #[ORM\Column(length: 32, unique: true, nullable: true)]
    private ?string $token = null;

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function isCompartida(): bool
    {
        return $this->token !== null;
    }

    /** Crea el enlace o lo renueva (el anterior deja de funcionar). */
    public function compartir(): static
    {
        $this->token = bin2hex(random_bytes(16));

        return $this;
    }

    public function dejarDeCompartir(): static
    {
        $this->token = null;

        return $this;
    }
}
