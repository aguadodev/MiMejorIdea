<?php

namespace App\Repository;

use App\Entity\RecetaEtiqueta;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Etiquetas privadas de las recetas. Consultas comunes en EtiquetaRepositoryTrait.
 *
 * @extends ServiceEntityRepository<RecetaEtiqueta>
 *
 * @method RecetaEtiqueta|null findOneByUserAndNombre(User $user, string $nombre)
 * @method RecetaEtiqueta|null findCompartida(string $token)
 */
class RecetaEtiquetaRepository extends ServiceEntityRepository implements EtiquetaRepositoryInterface
{
    use EtiquetaRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecetaEtiqueta::class);
    }

    public function crearEtiqueta(User $user, string $nombre): RecetaEtiqueta
    {
        return new RecetaEtiqueta($user, $nombre);
    }
}
