<?php

namespace App\Security\Voter;

use App\Entity\Tema;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Controla el acceso a los temas del cancionero.
 *
 * - VIEW: el propietario; cualquier usuario autenticado si el tema está
 *   compartido o es público; y también visitantes anónimos si es público.
 * - EDIT / DELETE: sólo el propietario (las adaptaciones y notas son personales).
 *
 * @extends Voter<string, Tema>
 */
final class TemaVoter extends Voter
{
    public const VIEW = 'TEMA_VIEW';
    public const EDIT = 'TEMA_EDIT';
    public const DELETE = 'TEMA_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true)
            && $subject instanceof Tema;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        /** @var Tema $subject */
        $user = $token->getUser();
        if (!$user instanceof User) {
            // Visitante sin registrar: sólo puede ver los temas públicos
            return $attribute === self::VIEW && $subject->esPublico();
        }

        // El administrador puede con todo
        if ($user->esAdmin()) {
            return true;
        }

        $esPropietario = $subject->esPropietario($user);

        return match ($attribute) {
            self::VIEW => $esPropietario || $subject->esCompartido(),
            self::EDIT, self::DELETE => $esPropietario,
            default => false,
        };
    }
}
