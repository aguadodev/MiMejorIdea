<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Comprobaciones de la cuenta al iniciar sesión. Se hacen DESPUÉS de validar
 * la contraseña, así los mensajes concretos no revelan a un extraño si un
 * correo está registrado.
 */
final class UserChecker implements UserCheckerInterface
{
    public const CUENTA_DESACTIVADA = 'Tu cuenta está desactivada. Si crees que es un error, contacta con el administrador.';
    public const CORREO_SIN_VERIFICAR = 'Todavía no has verificado tu correo electrónico: revisa tu bandeja de entrada.';

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof User) {
            return;
        }

        if (!$user->isEnabled()) {
            throw new CustomUserMessageAccountStatusException(self::CUENTA_DESACTIVADA);
        }

        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException(self::CORREO_SIN_VERIFICAR);
        }
    }
}
