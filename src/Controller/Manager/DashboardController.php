<?php

namespace App\Controller\Manager;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager')]
#[IsGranted('ROLE_MANAGER')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_manager_dashboard')]
    public function index(): Response
    {
        return $this->render('manager/dashboard.html.twig');
    }
}
