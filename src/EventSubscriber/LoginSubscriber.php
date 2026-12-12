<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Doctrine\ORM\EntityManagerInterface;



/**
 * Guarda la fecha del último acceso. Las comprobaciones de cuenta activa y
 * correo verificado están en App\Security\UserChecker.
 */
class LoginSubscriber implements EventSubscriberInterface
{

    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function onLoginSuccessEvent(LoginSuccessEvent $event): void
    {
        // Obtiene el usuario que ha iniciado sesión
        $user = $event->getAuthenticatedToken()->getUser();

        // Actualiza la fecha de último acceso
        /** @var \App\Entity\User $user */
        $user->setLastLogin(new \DateTime());
        // Persiste el usuario en la base de datos
        $this->entityManager->flush();
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccessEvent',
        ];
    }
}
