<?php

namespace App\Repository;

use App\Entity\ListaCompra;
use App\Entity\Menu;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ListaCompra>
 */
class ListaCompraRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ListaCompra::class);
    }

    /**
     * Listas del usuario, la más reciente primero.
     *
     * @return ListaCompra[]
     */
    public function findDeUsuario(User $user): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.user = :user')->setParameter('user', $user)
            ->orderBy('l.createdAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()->getResult();
    }

    /**
     * Listas generadas desde un menú, la más reciente primero.
     *
     * @return ListaCompra[]
     */
    public function findDeMenu(Menu $menu): array
    {
        return $this->findBy(['menu' => $menu], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    /** Lista compartida por su enlace secreto. */
    public function findCompartida(string $token): ?ListaCompra
    {
        return ctype_xdigit($token) ? $this->findOneBy(['token' => $token]) : null;
    }
}
