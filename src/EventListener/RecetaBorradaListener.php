<?php

namespace App\EventListener;

use App\Entity\MenuComida;
use App\Entity\Receta;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;

/**
 * Al borrar una receta, las comidas de los menús que la usan se quedan con su
 * título y sin receta (MenuComida::isRecetaBorrada). La clave foránea ya hace
 * SET NULL en MariaDB; esto lo hace también cuando el motor no aplica las
 * claves foráneas (SQLite en las pruebas).
 */
#[AsEntityListener(event: Events::preRemove, entity: Receta::class)]
final class RecetaBorradaListener
{
    public function preRemove(Receta $receta, PreRemoveEventArgs $args): void
    {
        $args->getObjectManager()->createQueryBuilder()
            ->update(MenuComida::class, 'c')
            ->set('c.receta', 'NULL')
            ->where('c.receta = :receta')
            ->setParameter('receta', $receta)
            ->getQuery()
            ->execute();
    }
}
