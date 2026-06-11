<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute($this->resolveDashboardRoute($this->getUser()->getRoles()));
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Intercepted by the logout firewall.');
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
