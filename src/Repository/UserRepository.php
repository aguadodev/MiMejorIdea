<?php

namespace App\Repository;

use App\Entity\ListaCompra;
use App\Entity\Location;
use App\Entity\Menu;
use App\Entity\Producto;
use App\Entity\Receta;
use App\Entity\Tema;
use App\Entity\User;
use App\Entity\Viaje;
use App\Entity\ViajeSolicitud;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public const ESTADO_TODOS = '';
    public const ESTADO_ACTIVOS = 'activos';
    public const ESTADO_DESACTIVADOS = 'desactivados';
    public const ESTADO_SIN_VERIFICAR = 'sin_verificar';
    public const ESTADO_ADMINISTRADORES = 'admin';

    /**
     * Listado para la gestión de usuarios.
     *
     * @param array{q?: ?string, estado?: ?string} $criterios
     *
     * @return list<User>
     */
    public function buscar(array $criterios = []): array
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.email', 'ASC');

        $q = trim((string) ($criterios['q'] ?? ''));
        if ($q !== '') {
            $qb->andWhere('LOWER(u.email) LIKE :q OR LOWER(u.username) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        match ($criterios['estado'] ?? self::ESTADO_TODOS) {
            self::ESTADO_ACTIVOS => $qb->andWhere('u.enabled = true'),
            self::ESTADO_DESACTIVADOS => $qb->andWhere('u.enabled = false'),
            self::ESTADO_SIN_VERIFICAR => $qb->andWhere('u.isVerified = false'),
            // roles es una columna JSON: basta con buscar el texto del rol
            self::ESTADO_ADMINISTRADORES => $qb->andWhere('u.roles LIKE :rol')->setParameter('rol', '%"ROLE_ADMIN"%'),
            default => null,
        };

        return $qb->getQuery()->getResult();
    }

    /**
     * Contenido que depende del usuario. Si tiene alguno no se puede borrar
     * (se perdería o quedaría huérfano): hay que desactivarlo.
     *
     * @return array{recetas: int, temas: int, viajes: int, solicitudes: int, ubicaciones: int}
     */
    public function contarContenido(User $user): array
    {
        $contar = fn (string $clase, string $campo): int => (int) $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(x.id)')
            ->from($clase, 'x')
            ->where("x.$campo = :user")
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'recetas' => $contar(Receta::class, 'user'),
            'menus' => $contar(Menu::class, 'user'),
            'listas' => $contar(ListaCompra::class, 'user'),
            'productos' => $contar(Producto::class, 'user'),
            'temas' => $contar(Tema::class, 'propietario'),
            'viajes' => $contar(Viaje::class, 'conductor'),
            'solicitudes' => $contar(ViajeSolicitud::class, 'pasajero'),
            'ubicaciones' => $contar(Location::class, 'user'),
        ];
    }

    /** Correo ya usado por otro usuario (sin distinguir mayúsculas) */
    public function emailEnUso(string $email, ?User $excepto = null): bool
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('LOWER(u.email) = :email')
            ->setParameter('email', mb_strtolower(trim($email)));
        if ($excepto?->getId() !== null) {
            $qb->andWhere('u.id != :id')->setParameter('id', $excepto->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
