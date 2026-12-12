<?php

namespace App\Form\DataTransformer;

use App\Entity\Ingrediente;
use App\Service\IngredienteResolver;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Campo de texto con el nombre del ingrediente <-> entidad Ingrediente.
 *
 * @implements DataTransformerInterface<Ingrediente, string>
 */
final class IngredienteToNombreTransformer implements DataTransformerInterface
{
    public function __construct(private readonly IngredienteResolver $resolver)
    {
    }

    public function transform(mixed $value): string
    {
        return $value instanceof Ingrediente ? (string) $value->getNombre() : '';
    }

    public function reverseTransform(mixed $value): ?Ingrediente
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (mb_strlen(Ingrediente::normalizarNombre((string) $value)) > Ingrediente::MAX_LONGITUD) {
            $error = new TransformationFailedException('Nombre de ingrediente demasiado largo.');
            $error->setInvalidMessage('El nombre del ingrediente es demasiado largo.');
            throw $error;
        }

        return $this->resolver->resolver((string) $value);
    }
}
