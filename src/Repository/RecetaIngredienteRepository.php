<?php

namespace App\Repository;

use App\Entity\Ingrediente;
use App\Entity\RecetaIngrediente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecetaIngrediente>
 */
class RecetaIngredienteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecetaIngrediente::class);
    }

    /**
     * Número de recetas distintas que usan el ingrediente (consulta a la base
     * de datos, no depende de que la colección inversa esté sincronizada).
     */
    public function contarRecetasQueUsan(Ingrediente $ingrediente): int
    {
        return (int) $this->createQueryBuilder('ri')
            ->select('COUNT(DISTINCT IDENTITY(ri.receta))')
            ->andWhere('ri.ingrediente = :ingrediente')
            ->setParameter('ingrediente', $ingrediente)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
