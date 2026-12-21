<?php

namespace App\Repository;

use App\Entity\EtiquetaInterface;
use App\Entity\User;

/**
 * Repositorio de etiquetas por usuario (de temas, de recetas...). Lo usan
 * el formulario, para reutilizar las etiquetas existentes y crear las nuevas,
 * y la gestión de «Mis etiquetas». Implementación común en EtiquetaRepositoryTrait.
 */
interface EtiquetaRepositoryInterface
{
    /** Etiqueta del usuario con ese nombre, sin distinguir mayúsculas. */
    public function findOneByUserAndNombre(User $user, string $nombre): ?object;

    /** Nueva etiqueta (sin persistir: se guarda en cascada con su contenido). */
    public function crearEtiqueta(User $user, string $nombre): EtiquetaInterface;

    /**
     * Nombres de las etiquetas del usuario: sugerencias del formulario y
     * filtro del listado. Sin usuario, ninguna.
     *
     * @return string[]
     */
    public function findNombresByUser(?User $user): array;

    /**
     * Etiquetas del usuario, por nombre.
     *
     * @return list<EtiquetaInterface>
     */
    public function findDeUsuario(User $user): array;

    /** Etiqueta compartida con ese enlace secreto (EtiquetaInterface), o null. */
    public function findCompartida(string $token): ?object;
}
