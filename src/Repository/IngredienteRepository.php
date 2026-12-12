<?php

namespace App\Repository;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\RecetaIngrediente;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ingrediente>
 */
class IngredienteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ingrediente::class);
    }

    public function add(Ingrediente $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Ingrediente $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Busca por nombre sin distinguir mayúsculas ni espacios sobrantes.
     */
    public function findOneByNombreNormalizado(string $nombre): ?Ingrediente
    {
        return $this->createQueryBuilder('i')
            ->where('LOWER(i.nombre) = :nombre')
            ->setParameter('nombre', mb_strtolower(Ingrediente::normalizarNombre($nombre)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Todos los nombres, ordenados (sugerencias del formulario de recetas).
     *
     * @return string[]
     */
    public function findNombres(): array
    {
        return $this->createQueryBuilder('i')
            ->select('i.nombre')
            ->orderBy('i.nombre', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * Ingredientes usados en alguna receta que el usuario puede ver, como
     * [id => nombre] ordenado por nombre (filtro del listado de recetas).
     *
     * @return array<int, string>
     */
    public function findUsadosEnRecetasVisibles(?User $user): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->select('DISTINCT i.id, i.nombre')
            ->from(Receta::class, 'r')
            ->join('r.lineas', 'l')
            ->join('l.ingrediente', 'i')
            ->orderBy('i.nombre', 'ASC');
        RecetaRepository::filtrarVisibles($qb, 'r', $user);

        return array_column($qb->getQuery()->getArrayResult(), 'nombre', 'id');
    }
    public const USO_TODOS = '';
    public const USO_CON_RECETAS = 'con';
    public const USO_SIN_RECETAS = 'sin';

    /** Campos por los que se puede ordenar el catálogo */
    public const ORDENES = ['nombre', 'recetas'];

    /**
     * Catálogo filtrado y ordenado, con el número de recetas visibles para el
     * usuario que usan cada ingrediente (las privadas ajenas no cuentan).
     *
     * El catálogo es pequeño (cientos de filas como mucho), así que se cuenta
     * aparte y se ordena en PHP en lugar de complicar la consulta.
     *
     * @param array{q?: ?string, uso?: ?string, orden?: ?string, direccion?: ?string} $criterios
     *
     * @return list<array{ingrediente: Ingrediente, recetas: int}>
     */
    public function buscar(?User $user, array $criterios = []): array
    {
        $qb = $this->createQueryBuilder('i')->orderBy('i.nombre', 'ASC');

        $q = Ingrediente::normalizarNombre((string) ($criterios['q'] ?? ''));
        if ($q !== '') {
            $qb->andWhere('LOWER(i.nombre) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        $conteo = $this->contarRecetasVisibles($user);
        $filas = [];
        foreach ($qb->getQuery()->getResult() as $ingrediente) {
            $filas[] = ['ingrediente' => $ingrediente, 'recetas' => $conteo[$ingrediente->getId()] ?? 0];
        }

        $uso = $criterios['uso'] ?? self::USO_TODOS;
        if ($uso === self::USO_CON_RECETAS || $uso === self::USO_SIN_RECETAS) {
            $con = $uso === self::USO_CON_RECETAS;
            $filas = array_values(array_filter($filas, fn (array $f) => ($f['recetas'] > 0) === $con));
        }

        $descendente = ($criterios['direccion'] ?? 'asc') === 'desc';
        if (($criterios['orden'] ?? 'nombre') === 'recetas') {
            // Por número de recetas; a igualdad, por nombre (orden estable)
            usort($filas, fn (array $a, array $b) => $descendente ? $b['recetas'] <=> $a['recetas'] : $a['recetas'] <=> $b['recetas']);
        } elseif ($descendente) {
            $filas = array_reverse($filas);
        }

        return $filas;
    }

    /**
     * Número de recetas visibles para el usuario que usan cada ingrediente.
     *
     * @return array<int, int> [id del ingrediente => recetas]
     */
    public function contarRecetasVisibles(?User $user): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->select('i.id', 'COUNT(DISTINCT r.id) AS recetas')
            ->from(Receta::class, 'r')
            ->join('r.lineas', 'l')
            ->join('l.ingrediente', 'i')
            ->groupBy('i.id');
        RecetaRepository::filtrarVisibles($qb, 'r', $user);

        return array_map('intval', array_column($qb->getQuery()->getArrayResult(), 'recetas', 'id'));
    }

    /**
     * Número de recetas que usan cada ingrediente, sean de quien sean
     * (para los administradores, que deciden fusiones y borrados).
     *
     * @return array<int, int> [id del ingrediente => recetas]
     */
    public function contarRecetasTotales(): array
    {
        $filas = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(l.ingrediente) AS id', 'COUNT(DISTINCT IDENTITY(l.receta)) AS recetas')
            ->from(RecetaIngrediente::class, 'l')
            ->groupBy('l.ingrediente')
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($filas, 'recetas', 'id'));
    }

    /**
     * Todos los ingredientes salvo uno, como [nombre => id] ordenado por
     * nombre (destino de una fusión).
     *
     * @return array<string, int>
     */
    public function findOpcionesExcepto(Ingrediente $excluido): array
    {
        $filas = $this->createQueryBuilder('i')
            ->select('i.id', 'i.nombre')
            ->andWhere('i.id <> :id')
            ->setParameter('id', $excluido->getId())
            ->orderBy('i.nombre', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($filas, 'id', 'nombre'));
    }
}
