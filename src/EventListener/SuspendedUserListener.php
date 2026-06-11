<?php

namespace App\EventListener;

use App\Entity\Utilisateur;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 0)]
class SuspendedUserListener
{
    public function __construct(
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof Utilisateur || !$user->isSuspended()) {
            return;
        }

        $request = $event->getRequest();
        if (\in_array($request->attributes->get('_route'), ['app_login', 'app_logout'], true)) {
            return;
        }

        $this->security->logout(false);
        $request->getSession()->getFlashBag()->add(
            'warning',
            'Votre compte a été suspendu par un administrateur.'
        );

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }
}
