<?php

namespace App\Repository;

use App\Entity\Producto;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Producto>
 */
class ProductoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /** @return Producto[] por nombre, con sus enlaces e ingrediente */
    public function findDeUsuario(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('e', 'i')
            ->leftJoin('p.enlaces', 'e')
            ->leftJoin('p.ingrediente', 'i')
            ->where('p.user = :user')->setParameter('user', $user)
            ->orderBy('p.nombre', 'ASC')
            ->getQuery()->getResult();
    }

    /** @return Producto[] */
    public function findHabituales(User $user): array
    {
        return array_values(array_filter($this->findDeUsuario($user), fn (Producto $p) => $p->isHabitual()));
    }

    /** Sin distinguir mayúsculas («leche» encuentra «Leche»). */
    public function findPorNombre(User $user, string $nombre): ?Producto
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user')->setParameter('user', $user)
            ->andWhere('LOWER(p.nombre) = :nombre')->setParameter('nombre', mb_strtolower(trim($nombre)))
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    /**
     * Para UniqueEntity: el nombre no se puede repetir sin distinguir
     * mayúsculas, sea cual sea la colación de la base de datos.
     *
     * @param array{user: ?User, nombre: ?string} $criterios
     *
     * @return Producto[]
     */
    public function findMismoNombre(array $criterios): array
    {
        $producto = $criterios['user'] !== null ? $this->findPorNombre($criterios['user'], (string) $criterios['nombre']) : null;

        return $producto !== null ? [$producto] : [];
    }

    /**
     * Producto preferido de cada ingrediente: el habitual y, si hay varios,
     * el primero por nombre.
     *
     * @return array<int, Producto> id de ingrediente => producto
     */
    public function findPorIngrediente(User $user): array
    {
        $productos = $this->createQueryBuilder('p')
            ->addSelect('e')
            ->leftJoin('p.enlaces', 'e')
            ->where('p.user = :user')->setParameter('user', $user)
            ->andWhere('p.ingrediente IS NOT NULL')
            ->orderBy('p.habitual', 'DESC')
            ->addOrderBy('p.nombre', 'ASC')
            ->getQuery()->getResult();

        $mapa = [];
        foreach ($productos as $producto) {
            $mapa[$producto->getIngrediente()->getId()] ??= $producto;
        }

        return $mapa;
    }

    /** @return list<string> claves de los supermercados de los que el usuario tiene enlaces */
    public function findSupermercados(User $user): array
    {
        $claves = $this->getEntityManager()->createQueryBuilder()
            ->select('DISTINCT e.supermercado')
            ->from(Producto::class, 'p')
            ->join('p.enlaces', 'e')
            ->where('p.user = :user')->setParameter('user', $user)
            ->andWhere("e.supermercado != ''")
            ->orderBy('e.supermercado', 'ASC')
            ->getQuery()->getSingleColumnResult();

        return array_values($claves);
    }
}
