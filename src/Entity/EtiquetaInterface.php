<?php

namespace App\Entity;

/**
 * Etiqueta libre que pertenece a un usuario (de temas, de recetas...).
 *
 * Es una clasificación privada: solo la ve su dueño, salvo que la comparta
 * con su enlace secreto (EtiquetaCompartibleTrait). Ver doc/ETIQUETAS.md.
 */
interface EtiquetaInterface
{
    public const MAX_LONGITUD = 50;

    public function getId(): ?int;

    public function getNombre(): ?string;

    public function setNombre(string $nombre): static;

    public function getUser(): ?User;

    public function getToken(): ?string;

    public function isCompartida(): bool;

    public function compartir(): static;

    public function dejarDeCompartir(): static;
}
