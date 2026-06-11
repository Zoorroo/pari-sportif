<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;

class RoleBasedRedirectListener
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
        if (!$user) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        $roles = $user->getRoles();

        if (str_starts_with($path, '/admin') && !in_array('ROLE_ADMIN', $roles, true)) {
            $event->setResponse(new RedirectResponse(
                $this->urlGenerator->generate($this->resolveDashboardRoute($roles))
            ));
        }

        if (str_starts_with($path, '/manager') && !in_array('ROLE_MANAGER', $roles, true) && !in_array('ROLE_ADMIN', $roles, true)) {
            $event->setResponse(new RedirectResponse(
                $this->urlGenerator->generate($this->resolveDashboardRoute($roles))
            ));
        }
    }

    /** @param list<string> $roles */
    private function resolveDashboardRoute(array $roles): string
    {
        if (in_array('ROLE_ADMIN', $roles, true)) {
            return 'app_admin_dashboard';
        }

        if (in_array('ROLE_MANAGER', $roles, true)) {
            return 'app_manager_dashboard';
        }

        return 'app_home';
    }
}
