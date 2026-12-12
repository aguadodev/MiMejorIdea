<?php

namespace App\Repository;

use App\Entity\Receta;
use App\Entity\EtiquetaInterface;
use App\Entity\RecetaEtiqueta;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecetaEtiqueta>
 */
class RecetaEtiquetaRepository extends ServiceEntityRepository implements EtiquetaRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecetaEtiqueta::class);
    }

    /**
     * Busca una etiqueta del usuario sin distinguir mayúsculas/minúsculas.
     */
    public function crearEtiqueta(User $user, string $nombre): RecetaEtiqueta
    {
        return new RecetaEtiqueta($user, $nombre);
    }

    public function findOneByUserAndNombre(User $user, string $nombre): ?RecetaEtiqueta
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

    /**
     * Nombres de las etiquetas del usuario (sugerencias del formulario).
     *
     * @return string[]
     */
    public function findNombresByUser(User $user): array
    {
        return $this->createQueryBuilder('e')
            ->select('e.nombre')
            ->where('e.user = :user')
            ->setParameter('user', $user)
            ->orderBy('e.nombre', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * Nombres distintos de las etiquetas usadas en recetas que el usuario puede
     * ver (propias, compartidas o públicas; sin usuario, sólo las públicas).
     * Se usan en el filtro del listado.
     *
     * @return string[]
     */
    public function findNombresVisiblesPara(?User $user): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->select('DISTINCT e.nombre')
            ->from(Receta::class, 'r')
            ->join('r.etiquetas', 'e');
        RecetaRepository::filtrarVisibles($qb, 'r', $user);
        $nombres = $qb->getQuery()->getSingleColumnResult();

        // Unifica variantes de mayúsculas entre usuarios ("Vegano" / "vegano")
        $unicos = [];
        foreach ($nombres as $nombre) {
            $unicos[mb_strtolower($nombre)] ??= $nombre;
        }
        uasort($unicos, 'strcasecmp');

        return array_values($unicos);
    }
}
