<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Security\UserChecker;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Si el administrador desactiva una cuenta con la sesión abierta, en su
 * siguiente petición se cierra la sesión (el usuario se recarga de la base
 * de datos en cada petición, así que el cambio se ve al momento).
 */
final class CuentaDesactivadaSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Después del firewall (prioridad 8), que es quien carga el usuario
        return [KernelEvents::REQUEST => ['onRequest', 7]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || $user->isEnabled()) {
            return;
        }

        $this->security->logout(false);

        $request = $event->getRequest();
        if ($request->hasSession()) {
            $request->getSession()->getFlashBag()->add('danger', UserChecker::CUENTA_DESACTIVADA);
        }
        $event->setResponse(new RedirectResponse($this->urls->generate('app_login')));
    }
}
