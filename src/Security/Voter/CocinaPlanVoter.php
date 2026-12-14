<?php

namespace App\Security\Voter;

use App\Entity\ListaCompra;
use App\Entity\Menu;
use App\Entity\Producto;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Menús semanales, listas de la compra y «Mis productos»: son privados de su propietario
 * (tampoco los ve el administrador). Una lista compartida con su enlace
 * secreto se abre por otra ruta, sin pasar por aquí.
 *
 * @extends Voter<string, Menu|ListaCompra|Producto>
 */
final class CocinaPlanVoter extends Voter
{
    public const GESTIONAR = 'COCINA_PLAN_GESTIONAR';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::GESTIONAR && ($subject instanceof Menu || $subject instanceof ListaCompra || $subject instanceof Producto);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->esPropietario($user);
    }
}
