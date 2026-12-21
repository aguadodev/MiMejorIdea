<?php

namespace App\Repository;

use App\Entity\Tema;
use App\Entity\User;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tema>
 */
class TemaRepository extends ServiceEntityRepository
{
    public const AMBITO_TODOS = 'todos';
    public const AMBITO_MIOS = 'mios';
    public const AMBITO_COMPARTIDOS = 'compartidos';

    /**
     * Campos por los que se puede ordenar el listado (lista blanca: el valor
     * que llega en la URL nunca se concatena directamente en el DQL).
     */
    public const ORDENES = [
        'titulo' => 't.titulo',
        'autor' => 't.autor',
        'anio' => 't.anio',
        'tonalidad' => 't.tonalidad',
        'dificultad' => 't.dificultad',
        'estado' => 't.estado',
        'creado' => 't.createdAt',
        'actualizado' => 't.updatedAt',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tema::class);
    }

    /**
     * Temas visibles para el usuario que cumplen los criterios del filtro.
     *
     * @param array{
     *     q?: ?string, etiqueta?: ?string, tonalidad?: ?string, dificultad?: ?int,
     *     estado?: ?TemaEstado, ambito?: ?string, orden?: ?string, direccion?: ?string
     * } $criterios
     *
     * @return Tema[]
     */
    public function buscar(User $user, array $criterios = []): array
    {
        $qb = $this->createQueryBuilder('t')
            ->addSelect('p', 'e')
            ->join('t.propietario', 'p')
            ->leftJoin('t.etiquetas', 'e');

        $this->aplicarAmbito($qb, $user, $criterios['ambito'] ?? self::AMBITO_TODOS);

        $texto = trim((string) ($criterios['q'] ?? ''));
        if ($texto !== '') {
            $qb->andWhere('LOWER(t.titulo) LIKE :q OR LOWER(t.autor) LIKE :q OR LOWER(t.adaptacion) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($texto) . '%');
        }

        $etiqueta = trim((string) ($criterios['etiqueta'] ?? ''));
        if ($etiqueta !== '') {
            // Solo las etiquetas propias (son privadas). Subconsulta para no
            // recortar las etiquetas que se muestran de cada tema
            $qb->andWhere($qb->expr()->in('t.id',
                $this->getEntityManager()->createQueryBuilder()
                    ->select('t2.id')
                    ->from(Tema::class, 't2')
                    ->join('t2.etiquetas', 'e2')
                    ->where('LOWER(e2.nombre) = :etiqueta')
                    ->andWhere('e2.user = :usuarioEtiqueta')
                    ->getDQL()
            ))->setParameter('etiqueta', mb_strtolower($etiqueta))->setParameter('usuarioEtiqueta', $user);
        }

        if (!empty($criterios['tonalidad'])) {
            $qb->andWhere('t.tonalidad = :tonalidad')->setParameter('tonalidad', $criterios['tonalidad']);
        }

        if (!empty($criterios['dificultad'])) {
            $qb->andWhere('t.dificultad = :dificultad')->setParameter('dificultad', (int) $criterios['dificultad']);
        }

        // El estado de aprendizaje es privado: filtrar por él solo trae temas
        // propios (también al administrador)
        if (($criterios['estado'] ?? null) instanceof TemaEstado) {
            $qb->andWhere('t.estado = :estado AND t.propietario = :yo')
                ->setParameter('estado', $criterios['estado']->value)
                ->setParameter('yo', $user);
        }

        $campo = self::ORDENES[$criterios['orden'] ?? ''] ?? self::ORDENES['titulo'];
        $direccion = strtolower((string) ($criterios['direccion'] ?? '')) === 'desc' ? 'DESC' : 'ASC';
        if ($campo === self::ORDENES['estado']) {
            // Los propios, por avance del aprendizaje; los ajenos, siempre al
            // final y por título, sin revelar su estado
            $qb->addSelect('CASE WHEN t.propietario = :yo THEN 0 ELSE 1 END AS HIDDEN ajeno')
                ->addSelect("CASE WHEN t.propietario != :yo THEN 0 WHEN t.estado = 'por_aprender' THEN 1 WHEN t.estado = 'aprendiendo' THEN 2 ELSE 3 END AS HIDDEN avance")
                ->setParameter('yo', $user)
                ->orderBy('ajeno', 'ASC')
                ->addOrderBy('avance', $direccion);
        } else {
            $qb->orderBy($campo, $direccion);
        }
        if ($campo !== 't.titulo') {
            $qb->addOrderBy('t.titulo', 'ASC');
        }

        return $qb->getQuery()->getResult();
    }

    private function aplicarAmbito(QueryBuilder $qb, User $user, ?string $ambito): void
    {
        // El administrador ve todos los temas, también los privados de otros
        if ($user->esAdmin()) {
            match ($ambito) {
                self::AMBITO_MIOS => $qb->andWhere('t.propietario = :user')->setParameter('user', $user),
                self::AMBITO_COMPARTIDOS => $qb->andWhere('t.propietario != :user')->setParameter('user', $user),
                default => null,
            };

            return;
        }

        $qb->setParameter('user', $user);

        switch ($ambito) {
            case self::AMBITO_MIOS:
                $qb->andWhere('t.propietario = :user');
                break;
            case self::AMBITO_COMPARTIDOS:
                $qb->andWhere('t.propietario != :user AND t.visibilidad IN (:compartido)')
                    ->setParameter('compartido', Visibilidad::visiblesParaRegistrados());
                break;
            default:
                $qb->andWhere('t.propietario = :user OR t.visibilidad IN (:compartido)')
                    ->setParameter('compartido', Visibilidad::visiblesParaRegistrados());
        }
    }

    public function add(Tema $tema, bool $flush = false): void
    {
        $this->getEntityManager()->persist($tema);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Tema $tema, bool $flush = false): void
    {
        $this->getEntityManager()->remove($tema);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
