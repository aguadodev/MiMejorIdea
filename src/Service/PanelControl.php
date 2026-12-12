<?php

namespace App\Service;

use App\Entity\ListaCompra;
use App\Entity\Menu;
use App\Entity\Receta;
use App\Entity\Tema;
use App\Entity\User;
use App\Entity\Viaje;
use App\Entity\ViajeSolicitud;
use App\Enum\Funcionalidad;
use App\Enum\TemaEstado;
use App\Enum\ViajeEstado;
use App\Enum\ViajeSolicitudEstado;
use App\Repository\IngredienteRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Datos de los bloques del panel de control: uno por cada funcionalidad que
 * el usuario tiene activada y, para los administradores, uno de
 * administración con lo propio de cada funcionalidad.
 */
final class PanelControl
{
    private const ULTIMOS = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IngredienteRepository $ingredientes,
        private readonly IngredienteDuplicados $duplicados,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>> [valor de Funcionalidad => datos del bloque]
     */
    public function bloques(User $user): array
    {
        $bloques = [];
        foreach ($user->getFuncionalidades() as $funcionalidad) {
            $bloques[$funcionalidad->value] = match ($funcionalidad) {
                Funcionalidad::COCINA => $this->cocina($user),
                Funcionalidad::CANCIONERO => $this->cancionero($user),
                Funcionalidad::COCHE => $this->coche($user),
            };
        }

        return $bloques;
    }

    /**
     * Lo que solo puede hacer el administrador, por funcionalidad.
     *
     * @return array<string, mixed>
     */
    public function administracion(): array
    {
        $nombres = $this->ingredientes->createQueryBuilder('i')
            ->select('i.id', 'i.nombre')
            ->getQuery()
            ->getArrayResult();
        $usados = $this->ingredientes->contarRecetasTotales();

        return [
            'usuarios' => $this->contar(User::class, 'x'),
            'usuariosSinVerificar' => $this->contar(User::class, 'x', 'x.isVerified = false'),
            'usuariosDesactivados' => $this->contar(User::class, 'x', 'x.enabled = false'),
            'recetas' => $this->contar(Receta::class, 'x'),
            'ingredientes' => \count($nombres),
            'ingredientesSinUso' => \count(array_diff_key(array_column($nombres, 'nombre', 'id'), $usados)),
            'posiblesDuplicados' => \count($this->duplicados->buscar(array_column($nombres, 'nombre', 'id'))),
            'temas' => $this->contar(Tema::class, 'x'),
            'viajesProximos' => $this->contar(Viaje::class, 'x', 'x.fechaHora > CURRENT_TIMESTAMP() AND x.estado != :cancelado', ['cancelado' => ViajeEstado::CANCELADO]),
        ];
    }

    /** @return array<string, mixed> */
    private function cocina(User $user): array
    {
        return [
            'total' => $this->contar(Receta::class, 'x', 'x.user = :user', ['user' => $user]),
            'menuSemana' => $this->em->getRepository(Menu::class)->findOneBy(['user' => $user, 'semana' => Menu::lunesDe(new \DateTimeImmutable())]),
            'listaReciente' => $this->em->getRepository(ListaCompra::class)->findOneBy(['user' => $user], ['createdAt' => 'DESC', 'id' => 'DESC']),
            'ultimas' => $this->em->createQueryBuilder()
                ->select('x')->from(Receta::class, 'x')
                ->where('x.user = :user')->setParameter('user', $user)
                ->orderBy('x.updatedAt', 'DESC')
                ->setMaxResults(self::ULTIMOS)
                ->getQuery()->getResult(),
        ];
    }

    /** @return array<string, mixed> */
    private function cancionero(User $user): array
    {
        $porEstado = $this->em->createQueryBuilder()
            ->select('x.estado AS estado', 'COUNT(x.id) AS n')->from(Tema::class, 'x')
            ->where('x.propietario = :user')->setParameter('user', $user)
            ->groupBy('x.estado')
            ->getQuery()->getArrayResult();

        $estados = [];
        foreach (TemaEstado::cases() as $estado) {
            $estados[$estado->value] = ['estado' => $estado, 'n' => 0];
        }
        foreach ($porEstado as $fila) {
            $valor = $fila['estado'] instanceof TemaEstado ? $fila['estado']->value : (string) $fila['estado'];
            if (isset($estados[$valor])) {
                $estados[$valor]['n'] = (int) $fila['n'];
            }
        }

        return [
            'total' => array_sum(array_column($estados, 'n')),
            'estados' => array_values($estados),
            'ultimos' => $this->em->createQueryBuilder()
                ->select('x')->from(Tema::class, 'x')
                ->where('x.propietario = :user')->setParameter('user', $user)
                ->orderBy('x.updatedAt', 'DESC')
                ->setMaxResults(self::ULTIMOS)
                ->getQuery()->getResult(),
        ];
    }

    /** @return array<string, mixed> */
    private function coche(User $user): array
    {
        $activo = 'x.fechaHora > CURRENT_TIMESTAMP() AND x.estado != :cancelado';

        return [
            'proximos' => $this->em->createQueryBuilder()
                ->select('x')->from(Viaje::class, 'x')
                ->where('x.conductor = :user AND ' . $activo)
                ->setParameter('user', $user)->setParameter('cancelado', ViajeEstado::CANCELADO)
                ->orderBy('x.fechaHora', 'ASC')
                ->setMaxResults(self::ULTIMOS)
                ->getQuery()->getResult(),
            // Solicitudes de otros a mis viajes, pendientes de responder
            'solicitudesRecibidas' => (int) $this->em->createQueryBuilder()
                ->select('COUNT(s.id)')->from(ViajeSolicitud::class, 's')
                ->join('s.viaje', 'v')
                ->where('v.conductor = :user AND s.estado = :pendiente')
                ->setParameter('user', $user)->setParameter('pendiente', ViajeSolicitudEstado::PENDIENTE)
                ->getQuery()->getSingleScalarResult(),
            // Mis solicitudes de plaza en viajes de otros
            'misSolicitudes' => $this->em->createQueryBuilder()
                ->select('s', 'v')->from(ViajeSolicitud::class, 's')
                ->join('s.viaje', 'v')
                ->where('s.pasajero = :user AND v.fechaHora > CURRENT_TIMESTAMP()')
                ->andWhere('s.estado IN (:vigentes)')
                ->setParameter('user', $user)
                ->setParameter('vigentes', [ViajeSolicitudEstado::PENDIENTE, ViajeSolicitudEstado::ACEPTADA])
                ->orderBy('v.fechaHora', 'ASC')
                ->setMaxResults(self::ULTIMOS)
                ->getQuery()->getResult(),
        ];
    }

    /**
     * @param class-string         $clase
     * @param array<string, mixed> $parametros
     */
    private function contar(string $clase, string $alias, ?string $donde = null, array $parametros = []): int
    {
        $qb = $this->em->createQueryBuilder()->select("COUNT($alias.id)")->from($clase, $alias);
        if ($donde !== null) {
            $qb->where($donde);
        }
        foreach ($parametros as $nombre => $valor) {
            $qb->setParameter($nombre, $valor);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
