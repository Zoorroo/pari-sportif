<?php

namespace App\Controller\User;

use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use App\Repository\SportEventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/events')]
class EventController extends AbstractController
{
    #[Route('', name: 'app_event_index')]
    public function index(Request $request, SportEventRepository $repository): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $total = $repository->countPublished();
        $pages = max(1, (int) ceil($total / 10));

        return $this->render('user/event/index.html.twig', [
            'events' => $repository->findPublishedPaginated($page, 10),
            'currentPage' => $page,
            'totalPages' => $pages,
        ]);
    }

    #[Route('/{id}', name: 'app_event_show', requirements: ['id' => '\d+'])]
    public function show(SportEvent $event): Response
    {
        if (SportEventStatus::PUBLIE !== $event->getStatus()) {
            throw $this->createNotFoundException('Cet événement n\'est pas disponible.');
        }

        return $this->redirectToRoute('app_bet_place', ['id' => $event->getId()]);
    }
}
