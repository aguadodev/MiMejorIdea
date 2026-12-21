<?php

namespace App\Repository;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\RecetaIngrediente;
use App\Entity\User;
use App\Enum\RecetaTipo;
use App\Enum\Visibilidad;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Receta>
 */
class RecetaRepository extends ServiceEntityRepository
{
    public const AMBITO_TODAS = 'todas';
    public const AMBITO_MIAS = 'mias';
    public const AMBITO_OTRAS = 'otras';

    /** Campos por los que se puede ordenar (lista blanca). */
    public const ORDENES = [
        'titulo' => 'r.titulo',
        'tipo' => 'r.tipo',
        'tiempo' => 'tiempoTotal',
        'dificultad' => 'r.dificultad',
        'creado' => 'r.createdAt',
        'actualizado' => 'r.updatedAt',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Receta::class);
    }

    /**
     * Restringe una consulta a las recetas que puede ver el usuario: las suyas
     * y las compartidas o públicas; sin usuario, sólo las públicas. El
     * administrador las ve todas.
     */
    public static function filtrarVisibles(QueryBuilder $qb, string $alias, ?User $user): void
    {
        if ($user?->esAdmin()) {
            return;
        }

        if ($user === null) {
            $qb->andWhere("$alias.visibilidad = :vis_publica")
                ->setParameter('vis_publica', Visibilidad::PUBLICO->value);

            return;
        }

        $qb->andWhere("$alias.user = :vis_user OR $alias.visibilidad IN (:vis_compartidas)")
            ->setParameter('vis_user', $user)
            ->setParameter('vis_compartidas', Visibilidad::visiblesParaRegistrados());
    }

    /**
     * Recetas visibles para el usuario que cumplen los criterios del filtro.
     *
     * @param array{
     *     q?: ?string, ingrediente?: ?int, con?: ?iterable, sin?: ?iterable, etiqueta?: ?string, tipo?: ?RecetaTipo,
     *     tiempoMax?: ?int, dificultad?: ?int, ambito?: ?string, orden?: ?string, direccion?: ?string
     * } $criterios
     *
     * «con»: recetas que llevan TODOS esos ingredientes (ids), como principal,
     * sustituto u opcional. «sin»: que no NECESITEN ninguno de ellos: se
     * descartan si alguno es una línea obligatoria sin un sustituto que no esté
     * también en «sin». «ingrediente» es un atajo de «con» con uno solo.
     *
     * @return Receta[]
     */
    public function buscar(?User $user, array $criterios = []): array
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('u', 'e')
            ->addSelect('CASE WHEN r.tiempoPreparacion IS NULL AND r.tiempoCoccion IS NULL THEN 1 ELSE 0 END AS HIDDEN sinTiempo')
            ->addSelect('(COALESCE(r.tiempoPreparacion, 0) + COALESCE(r.tiempoCoccion, 0)) AS HIDDEN tiempoTotal')
            ->join('r.user', 'u')
            ->leftJoin('r.etiquetas', 'e');

        self::filtrarVisibles($qb, 'r', $user);

        if ($user !== null) {
            switch ($criterios['ambito'] ?? self::AMBITO_TODAS) {
                case self::AMBITO_MIAS:
                    $qb->andWhere('r.user = :user')->setParameter('user', $user);
                    break;
                case self::AMBITO_OTRAS:
                    $qb->andWhere('r.user != :user')->setParameter('user', $user);
                    break;
            }
        }

        $texto = trim((string) ($criterios['q'] ?? ''));
        if ($texto !== '') {
            $qb->andWhere('LOWER(r.titulo) LIKE :q OR LOWER(r.elaboracion) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($texto) . '%');
        }

        $con = self::ids($criterios['con'] ?? []);
        if (!empty($criterios['ingrediente'])) {
            $con[] = (int) $criterios['ingrediente'];
        }
        $con = array_values(array_unique($con));
        if ($con !== []) {
            // Las que tienen todos: cuentan tantos ingredientes distintos de la lista como se piden
            $qb->andWhere($qb->expr()->in('r.id',
                $this->getEntityManager()->createQueryBuilder()
                    ->select('r2.id')
                    ->from(Receta::class, 'r2')
                    ->join('r2.lineas', 'l2')
                    ->where('l2.ingrediente IN (:con)')
                    ->groupBy('r2.id')
                    ->having('COUNT(DISTINCT l2.ingrediente) = :numCon')
                    ->getDQL()
            ))->setParameter('con', $con)->setParameter('numCon', \count($con));
        }

        $sin = self::ids($criterios['sin'] ?? []);
        if ($sin !== []) {
            $qb->andWhere($qb->expr()->notIn('r.id',
                $this->getEntityManager()->createQueryBuilder()
                    ->select('r4.id')
                    ->from(Receta::class, 'r4')
                    ->join('r4.lineas', 'l4')
                    ->where('l4.ingrediente IN (:sin)')
                    // Obligatoria y principal...
                    ->andWhere('l4.opcional = false')
                    ->andWhere('l4.alternativaDe IS NULL')
                    // ...y sin un sustituto aceptable
                    ->andWhere('NOT EXISTS (SELECT a4.id FROM ' . RecetaIngrediente::class . ' a4 WHERE a4.alternativaDe = l4 AND a4.ingrediente NOT IN (:sin))')
                    ->getDQL()
            ))->setParameter('sin', $sin);
        }

        $etiqueta = trim((string) ($criterios['etiqueta'] ?? ''));
        if ($etiqueta !== '' && $user !== null) {
            // Solo las etiquetas propias (son privadas). Subconsulta para no
            // recortar las etiquetas que se muestran de cada receta
            $qb->andWhere($qb->expr()->in('r.id',
                $this->getEntityManager()->createQueryBuilder()
                    ->select('r3.id')
                    ->from(Receta::class, 'r3')
                    ->join('r3.etiquetas', 'e3')
                    ->where('LOWER(e3.nombre) = :etiqueta')
                    ->andWhere('e3.user = :usuarioEtiqueta')
                    ->getDQL()
            ))->setParameter('etiqueta', mb_strtolower($etiqueta))->setParameter('usuarioEtiqueta', $user);
        }

        if (($criterios['tipo'] ?? null) instanceof RecetaTipo) {
            $qb->andWhere('r.tipo = :tipo')->setParameter('tipo', $criterios['tipo']->value);
        }

        if (!empty($criterios['tiempoMax'])) {
            // Sólo recetas con algún tiempo indicado
            $qb->andWhere('r.tiempoPreparacion IS NOT NULL OR r.tiempoCoccion IS NOT NULL')
                ->andWhere('COALESCE(r.tiempoPreparacion, 0) + COALESCE(r.tiempoCoccion, 0) <= :tiempoMax')
                ->setParameter('tiempoMax', (int) $criterios['tiempoMax']);
        }

        if (!empty($criterios['dificultad'])) {
            $qb->andWhere('r.dificultad = :dificultad')->setParameter('dificultad', (int) $criterios['dificultad']);
        }

        $orden = $criterios['orden'] ?? 'titulo';
        $campo = self::ORDENES[$orden] ?? self::ORDENES['titulo'];
        $direccion = strtolower((string) ($criterios['direccion'] ?? '')) === 'desc' ? 'DESC' : 'ASC';
        if ($campo === 'tiempoTotal') {
            // Las recetas sin tiempo, siempre al final
            $qb->orderBy('sinTiempo', 'ASC')->addOrderBy('tiempoTotal', $direccion);
        } else {
            $qb->orderBy($campo, $direccion);
        }
        if ($campo !== 'r.titulo') {
            $qb->addOrderBy('r.titulo', 'ASC');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Recetas visibles con sus líneas e ingredientes cargados, para «¿Qué cocino?».
     *
     * @param array{tipo?: ?RecetaTipo, tiempoMax?: ?int} $criterios
     *
     * @return Receta[]
     */
    public function findConIngredientes(?User $user, array $criterios = []): array
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('l', 'i')
            ->join('r.lineas', 'l')
            ->join('l.ingrediente', 'i')
            ->orderBy('r.titulo', 'ASC');
        self::filtrarVisibles($qb, 'r', $user);

        if (($criterios['tipo'] ?? null) instanceof RecetaTipo) {
            $qb->andWhere('r.tipo = :tipo')->setParameter('tipo', $criterios['tipo']->value);
        }
        if (!empty($criterios['tiempoMax'])) {
            $qb->andWhere('r.tiempoPreparacion IS NOT NULL OR r.tiempoCoccion IS NOT NULL')
                ->andWhere('COALESCE(r.tiempoPreparacion, 0) + COALESCE(r.tiempoCoccion, 0) <= :tiempoMax')
                ->setParameter('tiempoMax', (int) $criterios['tiempoMax']);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Ids de ingrediente de un filtro: acepta enteros o entidades.
     *
     * @return list<int>
     */
    private static function ids(iterable $valores): array
    {
        $ids = [];
        foreach ($valores as $valor) {
            $id = $valor instanceof Ingrediente ? $valor->getId() : (int) $valor;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    public function add(Receta $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Receta $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
