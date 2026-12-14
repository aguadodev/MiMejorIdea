<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Entity\ListaCompraItem;
use App\Entity\User;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Sugerencias para «Añadir a mano» en la lista de la compra, para no
 * escribir cada vez lo mismo. Por orden de preferencia (si un nombre se
 * repite, gana el primero):
 *
 * 1. «Mis productos», con su cantidad de siempre.
 * 2. Lo que el usuario ya escribió a mano en sus listas, con la última cantidad.
 * 3. Los ingredientes del catálogo.
 *
 * Cada sugerencia lleva su pasillo, para rellenarlo al elegirla.
 */
final class ListaCompraSugerencias
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductoRepository $productos,
    ) {
    }

    /** @return list<array{nombre: string, pasillo: ?string, cantidad: ?string}> */
    public function para(User $user): array
    {
        $sugerencias = [];
        $anadir = function (?string $nombre, ?string $pasillo, ?string $cantidad) use (&$sugerencias): void {
            $nombre = trim((string) $nombre);
            if ($nombre !== '') {
                $sugerencias[mb_strtolower($nombre)] ??= ['nombre' => $nombre, 'pasillo' => $pasillo, 'cantidad' => $cantidad];
            }
        };

        foreach ($this->productos->findDeUsuario($user) as $producto) {
            $anadir($producto->getNombre(), $producto->getPasillo()?->value, $producto->getCantidadHabitual());
        }

        // Lo más reciente primero, para quedarse con la última cantidad
        $manuales = $this->em->createQueryBuilder()
            ->select('i.nombre', 'i.pasillo', 'i.cantidad')
            ->from(ListaCompraItem::class, 'i')
            ->join('i.lista', 'l')
            ->where('l.user = :user')->setParameter('user', $user)
            ->andWhere('i.manual = true')
            ->orderBy('i.id', 'DESC')
            ->setMaxResults(500)
            ->getQuery()->getArrayResult();
        foreach ($manuales as $fila) {
            $pasillo = $fila['pasillo'];
            $anadir($fila['nombre'], $pasillo instanceof \BackedEnum ? $pasillo->value : $pasillo, $fila['cantidad']);
        }

        $ingredientes = $this->em->getRepository(Ingrediente::class)->findBy([], ['nombre' => 'ASC']);
        foreach ($ingredientes as $ingrediente) {
            $anadir($ingrediente->getNombre(), $ingrediente->getPasillo()?->value, null);
        }

        return array_values($sugerencias);
    }
}
