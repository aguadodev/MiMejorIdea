<?php

namespace App\Security\Voter;

use App\Entity\Location;
use App\Entity\User;
use App\Repository\ViajeRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Controla el acceso a las localizaciones, que contienen datos personales
 * (domicilio, lugar de trabajo, coordenadas).
 *
 * - VIEW: el propietario, o cualquier usuario autenticado si la localización
 *   es origen o destino de un viaje publicado (los viajes ya son visibles
 *   para usuarios autenticados).
 * - DELETE: sólo el propietario.
 * - EDIT: sólo el propietario, tampoco el administrador: el nombre propio y
 *   la ubicación son datos personales.
 *
 * @extends Voter<string, Location>
 */
final class LocationVoter extends Voter
{
    public const VIEW = 'LOCATION_VIEW';
    public const DELETE = 'LOCATION_DELETE';
    public const EDIT = 'LOCATION_EDIT';

    public function __construct(private readonly ViajeRepository $viajeRepository)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::DELETE, self::EDIT], true)
            && $subject instanceof Location;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Location $subject */
        $isOwner = $subject->getUser() !== null && $subject->getUser()->getId() === $user->getId();

        if ($attribute === self::EDIT) {
            return $isOwner;
        }

        // El administrador puede con todo lo demás
        if ($user->esAdmin()) {
            return true;
        }

        return match ($attribute) {
            self::VIEW => $isOwner || $this->viajeRepository->usaLocalizacion($subject),
            self::DELETE => $isOwner,
            default => false,
        };
    }
}
