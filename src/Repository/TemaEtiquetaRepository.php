<?php

namespace App\Repository;

use App\Entity\Tema;
use App\Entity\EtiquetaInterface;
use App\Entity\TemaEtiqueta;
use App\Entity\User;
use App\Enum\Visibilidad;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TemaEtiqueta>
 */
class TemaEtiquetaRepository extends ServiceEntityRepository implements EtiquetaRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TemaEtiqueta::class);
    }

    /**
     * Busca una etiqueta del usuario sin distinguir mayúsculas/minúsculas.
     */
    public function crearEtiqueta(User $user, string $nombre): TemaEtiqueta
    {
        return new TemaEtiqueta($user, $nombre);
    }

    public function findOneByUserAndNombre(User $user, string $nombre): ?TemaEtiqueta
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
     * Nombres distintos de las etiquetas usadas en temas que el usuario puede
     * ver (propios o compartidos). Se usan en el filtro del listado.
     *
     * @return string[]
     */
    public function findNombresVisiblesPara(User $user): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->select('DISTINCT e.nombre')
            ->from(Tema::class, 't')
            ->join('t.etiquetas', 'e');
        // El administrador ve todos los temas
        if (!$user->esAdmin()) {
            $qb->where('t.propietario = :user OR t.visibilidad IN (:compartido)')
                ->setParameter('user', $user)
                ->setParameter('compartido', Visibilidad::visiblesParaRegistrados());
        }
        $nombres = $qb->getQuery()->getSingleColumnResult();

        // Unifica variantes de mayúsculas entre usuarios ("Rock" / "rock")
        $unicos = [];
        foreach ($nombres as $nombre) {
            $unicos[mb_strtolower($nombre)] ??= $nombre;
        }
        uasort($unicos, 'strcasecmp');

        return array_values($unicos);
    }
}
