<?php

namespace App\Repository;

use App\Entity\User;

/**
 * Consultas comunes a los repositorios de etiquetas por usuario
 * (TemaEtiquetaRepository, RecetaEtiquetaRepository). Las etiquetas son
 * privadas: todo se busca dentro de las del usuario.
 */
trait EtiquetaRepositoryTrait
{
    public function findOneByUserAndNombre(User $user, string $nombre): ?object
    {
        return $this->createQueryBuilder('e')
            ->where('e.user = :user')
            ->andWhere('LOWER(e.nombre) = :nombre')
            ->setParameter('user', $user)
            ->setParameter('nombre', mb_strtolower($nombre))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return string[] */
    public function findNombresByUser(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return $this->createQueryBuilder('e')
            ->select('e.nombre')
            ->where('e.user = :user')
            ->setParameter('user', $user)
            ->orderBy('e.nombre', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findDeUsuario(User $user): array
    {
        $etiquetas = $this->findBy(['user' => $user]);
        usort($etiquetas, fn ($a, $b) => strcasecmp((string) $a->getNombre(), (string) $b->getNombre()));

        return $etiquetas;
    }

    public function findCompartida(string $token): ?object
    {
        if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }

        return $this->findOneBy(['token' => $token]);
    }
}
