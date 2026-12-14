<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Entity\ListaCompraItem;
use App\Entity\Producto;
use App\Entity\RecetaIngrediente;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fusiona dos ingredientes del catálogo: las recetas que usaban el de origen
 * pasan a usar el de destino y el de origen se borra. Ver doc/COCINA.md.
 */
final class IngredienteFusionador
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @return int Líneas de receta que han cambiado de ingrediente
     */
    public function fusionar(Ingrediente $origen, Ingrediente $destino): int
    {
        if ($origen === $destino || $origen->getId() === $destino->getId()) {
            throw new \InvalidArgumentException('No se puede fusionar un ingrediente consigo mismo.');
        }

        return $this->em->wrapInTransaction(function () use ($origen, $destino): int {
            // Una receta puede acabar con dos líneas del mismo ingrediente
            // (p. ej. "Aceite: 2 cda" y "AOVE: 50 ml"): se conservan las dos,
            // porque cantidades y unidades pueden no ser sumables.
            $lineas = $this->em->createQueryBuilder()
                ->update(RecetaIngrediente::class, 'l')
                ->set('l.ingrediente', ':destino')
                ->where('l.ingrediente = :origen')
                ->setParameter('destino', $destino)
                ->setParameter('origen', $origen)
                ->getQuery()
                ->execute();

            // Las listas de la compra guardadas y «Mis productos» también pasan al que se queda
            foreach ([ListaCompraItem::class, Producto::class] as $clase) {
                $this->em->createQueryBuilder()
                    ->update($clase, 'x')
                    ->set('x.ingrediente', ':destino')
                    ->where('x.ingrediente = :origen')
                    ->setParameter('destino', $destino)
                    ->setParameter('origen', $origen)
                    ->getQuery()
                    ->execute();
            }

            $destino->setNotas(self::unirNotas($destino->getNotas(), $origen->getNotas(), $origen->getNombre()));

            // Las líneas ya cargadas en memoria apuntarían al ingrediente borrado
            foreach ($origen->getUsos() as $linea) {
                $linea->setIngrediente($destino);
            }

            $this->em->remove($origen);
            $this->em->flush();

            return $lineas;
        });
    }

    /**
     * Conserva las notas del ingrediente fusionado, sin repetirlas.
     */
    private static function unirNotas(?string $destino, ?string $origen, ?string $nombreOrigen): ?string
    {
        $origen = trim((string) $origen);
        if ($origen === '' || str_contains((string) $destino, $origen)) {
            return $destino;
        }

        $anadido = sprintf('(De «%s») %s', $nombreOrigen, $origen);

        return trim((string) $destino) === '' ? $anadido : rtrim((string) $destino) . "\n" . $anadido;
    }
}
