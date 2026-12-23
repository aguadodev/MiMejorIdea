<?php

namespace App\Service;

use App\Entity\EtiquetaInterface;
use App\Entity\User;
use App\Enum\Visibilidad;
use App\Form\DataTransformer\EtiquetasToStringTransformer;
use App\Repository\EtiquetaRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * «Mis etiquetas», común a temas y recetas: qué contenidos tiene cada
 * etiqueta, cuántos de cada visibilidad, renombrar (o fusionar, si el nombre
 * nuevo ya existe) y borrar. El contenido es una clase con la relación
 * «etiquetas» y los métodos addEtiqueta() y removeEtiqueta() (Tema, Receta).
 * Ver doc/ETIQUETAS.md.
 */
final class EtiquetaGestor
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * Contenidos con esa etiqueta, por título.
     *
     * @param class-string $clase
     *
     * @return list<object>
     */
    public function contenidos(EtiquetaInterface $etiqueta, string $clase): array
    {
        return $this->em->createQueryBuilder()
            ->select('c', 'en')
            ->from($clase, 'c')
            // Los enlaces (vídeos de YouTube, en la página compartida) en la misma consulta
            ->leftJoin('c.enlaces', 'en')
            ->join('c.etiquetas', 'e')
            ->where('e = :etiqueta')->setParameter('etiqueta', $etiqueta)
            ->orderBy('c.titulo', 'ASC')
            ->getQuery()->getResult();
    }

    /**
     * Cuántos contenidos de cada visibilidad tiene cada etiqueta del usuario.
     *
     * @param class-string $clase
     *
     * @return array<int, array<string, int>> id de etiqueta => [visibilidad => número]
     */
    public function recuento(User $user, string $clase): array
    {
        $filas = $this->em->createQueryBuilder()
            ->select('e.id AS etiqueta', 'c.visibilidad AS visibilidad', 'COUNT(c.id) AS numero')
            ->from($clase, 'c')
            ->join('c.etiquetas', 'e')
            ->where('e.user = :user')->setParameter('user', $user)
            ->groupBy('e.id', 'c.visibilidad')
            ->getQuery()->getArrayResult();

        $recuento = [];
        foreach ($filas as $fila) {
            $visibilidad = $fila['visibilidad'] instanceof Visibilidad ? $fila['visibilidad']->value : (string) $fila['visibilidad'];
            $recuento[(int) $fila['etiqueta']][$visibilidad] = (int) $fila['numero'];
        }

        return $recuento;
    }

    /**
     * Cambia el nombre. Si el usuario ya tiene otra etiqueta con ese nombre
     * (sin distinguir mayúsculas), las fusiona: sus contenidos pasan a esa
     * otra y esta se borra. Devuelve la etiqueta que queda.
     *
     * @param class-string $clase
     *
     * @throws \InvalidArgumentException si el nombre está vacío o es demasiado largo
     */
    public function renombrar(EtiquetaInterface $etiqueta, string $nombre, string $clase, EtiquetaRepositoryInterface $repositorio): EtiquetaInterface
    {
        $nombre = EtiquetasToStringTransformer::normalizar($nombre);
        if ($nombre === '') {
            throw new \InvalidArgumentException('Escribe el nombre de la etiqueta.');
        }
        if (mb_strlen($nombre) > EtiquetaInterface::MAX_LONGITUD) {
            throw new \InvalidArgumentException(sprintf('El nombre puede tener como máximo %d caracteres.', EtiquetaInterface::MAX_LONGITUD));
        }
        if (str_contains($nombre, EtiquetasToStringTransformer::SEPARADOR)) {
            throw new \InvalidArgumentException('El nombre no puede llevar comas.');
        }

        $otra = $repositorio->findOneByUserAndNombre($etiqueta->getUser(), $nombre);
        if ($otra === null || $otra === $etiqueta) {
            $etiqueta->setNombre($nombre);
            $this->em->flush();

            return $etiqueta;
        }

        foreach ($this->contenidos($etiqueta, $clase) as $contenido) {
            $contenido->removeEtiqueta($etiqueta);
            $contenido->addEtiqueta($otra);
        }
        $this->em->remove($etiqueta);
        $this->em->flush();

        return $otra;
    }

    /**
     * Quita la etiqueta de sus contenidos (que no cambian) y la borra.
     *
     * @param class-string $clase
     */
    public function borrar(EtiquetaInterface $etiqueta, string $clase): void
    {
        foreach ($this->contenidos($etiqueta, $clase) as $contenido) {
            $contenido->removeEtiqueta($etiqueta);
        }
        $this->em->remove($etiqueta);
        $this->em->flush();
    }
}
