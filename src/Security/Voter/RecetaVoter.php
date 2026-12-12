<?php

namespace App\Security\Voter;

use App\Entity\Receta;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Controla el acceso a las recetas (mismas reglas que los temas):
 *
 * - VIEW: el autor; cualquier usuario autenticado si la receta está
 *   compartida o es pública; y también visitantes anónimos si es pública.
 * - EDIT / DELETE: sólo el autor.
 *
 * @extends Voter<string, Receta>
 */
final class RecetaVoter extends Voter
{
    public const VIEW = 'RECETA_VIEW';
    public const EDIT = 'RECETA_EDIT';
    public const DELETE = 'RECETA_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true)
            && $subject instanceof Receta;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        /** @var Receta $subject */
        $user = $token->getUser();
        if (!$user instanceof User) {
            return $attribute === self::VIEW && $subject->esPublica();
        }

        // El administrador puede con todo
        if ($user->esAdmin()) {
            return true;
        }

        $esAutor = $subject->esPropietario($user);

        return match ($attribute) {
            self::VIEW => $esAutor || $subject->esCompartida(),
            self::EDIT, self::DELETE => $esAutor,
            default => false,
        };
    }
}
