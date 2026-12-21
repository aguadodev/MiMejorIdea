<?php

namespace App\Form\DataTransformer;

use App\Entity\EtiquetaInterface;
use App\Entity\User;
use App\Repository\EtiquetaRepositoryInterface;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Convierte la colección de etiquetas (de un tema, de una receta...) en texto separado por comas
 * ("rock, Los del Garaje, acústico") y viceversa.
 *
 * Al enviar el formulario reutiliza las etiquetas que el usuario ya tiene
 * (sin distinguir mayúsculas) y crea las nuevas, que se persisten en cascada
 * al guardar el contenido.
 *
 * @implements DataTransformerInterface<iterable<EtiquetaInterface>, string>
 */
final class EtiquetasToStringTransformer implements DataTransformerInterface
{
    public const SEPARADOR = ',';
    private const MAX_ETIQUETAS = 20;

    public function __construct(
        private readonly EtiquetaRepositoryInterface $repository,
        private readonly User $user,
    ) {
    }

    /**
     * Nombre de etiqueta limpio: sin caracteres de control ni espacios de más.
     * Lo usa también «Mis etiquetas» al renombrar.
     */
    public static function normalizar(string $nombre): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\p{C}/u', '', $nombre)));
    }

    public function transform(mixed $value): string
    {
        if (!is_iterable($value)) {
            return '';
        }

        $nombres = [];
        foreach ($value as $etiqueta) {
            $nombres[] = $etiqueta->getNombre();
        }

        return implode(self::SEPARADOR, $nombres);
    }

    /**
     * @return EtiquetaInterface[]
     */
    public function reverseTransform(mixed $value): array
    {
        if ($value === null || trim((string) $value) === '') {
            return [];
        }

        $etiquetas = [];
        foreach (explode(self::SEPARADOR, (string) $value) as $nombre) {
            $nombre = self::normalizar($nombre);
            if ($nombre === '') {
                continue;
            }

            if (mb_strlen($nombre) > EtiquetaInterface::MAX_LONGITUD) {
                $error = new TransformationFailedException(sprintf('Etiqueta demasiado larga: "%s"', $nombre));
                $error->setInvalidMessage('Cada etiqueta puede tener como máximo {{ max }} caracteres.', [
                    '{{ max }}' => EtiquetaInterface::MAX_LONGITUD,
                ]);
                throw $error;
            }

            $clave = mb_strtolower($nombre);
            if (isset($etiquetas[$clave])) {
                continue;
            }

            $etiquetas[$clave] = $this->repository->findOneByUserAndNombre($this->user, $nombre)
                ?? $this->repository->crearEtiqueta($this->user, $nombre);
        }

        if (\count($etiquetas) > self::MAX_ETIQUETAS) {
            $error = new TransformationFailedException('Demasiadas etiquetas.');
            $error->setInvalidMessage('Puedes asignar como máximo {{ max }} etiquetas.', [
                '{{ max }}' => self::MAX_ETIQUETAS,
            ]);
            throw $error;
        }

        return array_values($etiquetas);
    }
}
