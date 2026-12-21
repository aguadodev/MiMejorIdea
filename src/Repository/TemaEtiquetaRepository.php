<?php

namespace App\Repository;

use App\Entity\TemaEtiqueta;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Etiquetas privadas de los temas. Consultas comunes en EtiquetaRepositoryTrait.
 *
 * @extends ServiceEntityRepository<TemaEtiqueta>
 *
 * @method TemaEtiqueta|null findOneByUserAndNombre(User $user, string $nombre)
 * @method TemaEtiqueta|null findCompartida(string $token)
 */
class TemaEtiquetaRepository extends ServiceEntityRepository implements EtiquetaRepositoryInterface
{
    use EtiquetaRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TemaEtiqueta::class);
    }

    public function crearEtiqueta(User $user, string $nombre): TemaEtiqueta
    {
        return new TemaEtiqueta($user, $nombre);
    }
}
