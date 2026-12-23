<?php

namespace App\Repository;

use App\Entity\Location;
use App\Entity\PerfilPersonal;
use App\Entity\User;
use App\Entity\Viaje;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Location>
 */
class LocationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Location::class);
    }


// src/Repository/LocationRepository.php

/**
 * @return Location[]
 */
public function findByUser(User $user): array
{
    return $this->createQueryBuilderByUser($user)
        ->getQuery()
        ->getResult();
}

/**
 * Para qué se usa cada localización del usuario: casa o trabajo de su perfil
 * y número de viajes que salen o llegan a ella. Una localización en uso no se
 * puede borrar (claves ajenas).
 *
 * @return array<int, array{casa: bool, trabajo: bool, viajes: int}> por id de localización
 */
public function usos(User $user): array
{
    $usos = [];
    $uso = function (?int $id) use (&$usos): ?int {
        if ($id !== null) {
            $usos[$id] ??= ['casa' => false, 'trabajo' => false, 'viajes' => 0];
        }

        return $id;
    };

    $perfil = $this->getEntityManager()->getRepository(PerfilPersonal::class)->findOneBy(['user' => $user]);
    if (($id = $uso($perfil?->getHomeLocation()?->getId())) !== null) {
        $usos[$id]['casa'] = true;
    }
    if (($id = $uso($perfil?->getWorkLocation()?->getId())) !== null) {
        $usos[$id]['trabajo'] = true;
    }

    foreach (['startLocation', 'endLocation'] as $campo) {
        $filas = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(v.' . $campo . ') AS localizacion', 'COUNT(v.id) AS n')
            ->from(Viaje::class, 'v')
            ->join('v.' . $campo, 'l')
            ->where('l.user = :user')->setParameter('user', $user)
            ->groupBy('localizacion')
            ->getQuery()->getArrayResult();
        foreach ($filas as $fila) {
            $usos[$uso((int) $fila['localizacion'])]['viajes'] += (int) $fila['n'];
        }
    }

    return $usos;
}

public function createQueryBuilderByUser(User $user): QueryBuilder
{
    return $this->createQueryBuilder('l')
        ->where('l.user = :user')
        ->setParameter('user', $user)
        ->orderBy('l.address', 'ASC');
}

public function createQueryBuilderByUserOrNull(User $user): QueryBuilder
{
    return $this->createQueryBuilder('l')
        ->where('l.user = :user')
        ->orWhere('l.user is null')
        ->setParameter('user', $user)
        ->orderBy('l.address', 'ASC');
}


    //    /**
    //     * @return Location[] Returns an array of Location objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Location
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
