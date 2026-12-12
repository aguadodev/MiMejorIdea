<?php

namespace App\Repository;

use App\Entity\Menu;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    /**
     * Menús del usuario, el más reciente primero.
     *
     * @return Menu[]
     */
    public function findDeUsuario(User $user): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.user = :user')->setParameter('user', $user)
            ->orderBy('m.semana', 'DESC')
            ->getQuery()->getResult();
    }

    /** Menú del usuario para la semana que contiene la fecha. */
    public function findSemana(User $user, \DateTimeInterface $fecha): ?Menu
    {
        return $this->findOneBy(['user' => $user, 'semana' => Menu::lunesDe($fecha)]);
    }
}
