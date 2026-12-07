<?php

namespace App\Form\DataTransformer;

use App\Entity\TemaEtiqueta;
use App\Entity\User;
use App\Repository\TemaEtiquetaRepository;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Convierte la colección de etiquetas de un tema en texto separado por comas
 * ("rock, Los del Garaje, acústico") y viceversa.
 *
 * Al enviar el formulario reutiliza las etiquetas que el usuario ya tiene
 * (sin distinguir mayúsculas) y crea las nuevas, que se persisten en cascada
 * al guardar el tema.
 *
 * @implements DataTransformerInterface<iterable<TemaEtiqueta>, string>
 */
final class EtiquetasToStringTransformer implements DataTransformerInterface
{
    public const SEPARADOR = ',';
    private const MAX_ETIQUETAS = 20;

    public function __construct(
        private readonly TemaEtiquetaRepository $repository,
        private readonly User $user,
    ) {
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
     * @return TemaEtiqueta[]
     */
    public function reverseTransform(mixed $value): array
    {
        if ($value === null || trim((string) $value) === '') {
            return [];
        }

        $etiquetas = [];
        foreach (explode(self::SEPARADOR, (string) $value) as $nombre) {
            // Normaliza espacios y elimina caracteres de control
            $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\p{C}/u', '', $nombre)));
            if ($nombre === '') {
                continue;
            }

            if (mb_strlen($nombre) > TemaEtiqueta::MAX_LONGITUD) {
                $error = new TransformationFailedException(sprintf('Etiqueta demasiado larga: "%s"', $nombre));
                $error->setInvalidMessage('Cada etiqueta puede tener como máximo {{ max }} caracteres.', [
                    '{{ max }}' => TemaEtiqueta::MAX_LONGITUD,
                ]);
                throw $error;
            }

            $clave = mb_strtolower($nombre);
            if (isset($etiquetas[$clave])) {
                continue;
            }

            $etiquetas[$clave] = $this->repository->findOneByUserAndNombre($this->user, $nombre)
                ?? new TemaEtiqueta($this->user, $nombre);
        }

        if (\count($etiquetas) > self::MAX_ETIQUETAS) {
            $error = new TransformationFailedException('Demasiadas etiquetas.');
            $error->setInvalidMessage('Puedes asignar como máximo {{ max }} etiquetas a un tema.', [
                '{{ max }}' => self::MAX_ETIQUETAS,
            ]);
            throw $error;
        }

        return array_values($etiquetas);
    }
}
