<?php

namespace App\Repository;

use App\Entity\EtiquetaInterface;
use App\Entity\User;

/**
 * Repositorio de etiquetas por usuario: lo usa el formulario para reutilizar
 * las etiquetas existentes y crear las nuevas.
 */
interface EtiquetaRepositoryInterface
{
    /** Etiqueta del usuario con ese nombre, sin distinguir mayúsculas. */
    public function findOneByUserAndNombre(User $user, string $nombre): ?EtiquetaInterface;

    /** Nueva etiqueta (sin persistir: se guarda en cascada con su contenido). */
    public function crearEtiqueta(User $user, string $nombre): EtiquetaInterface;

    /**
     * Nombres de las etiquetas del usuario, para las sugerencias del formulario.
     *
     * @return string[]
     */
    public function findNombresByUser(User $user): array;
}
