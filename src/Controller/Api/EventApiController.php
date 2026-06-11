<?php

namespace App\Controller\Api;

use App\DTO\EventDetailApiDto;
use App\DTO\EventSummaryApiDto;
use App\Repository\SportEventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/events')]
class EventApiController extends AbstractController
{
    #[Route('', name: 'api_events_index', methods: ['GET'])]
    public function index(SportEventRepository $sportEventRepository): JsonResponse
    {
        $data = array_map(
            static fn ($event) => EventSummaryApiDto::fromEntity($event)->toArray(),
            $sportEventRepository->findAllPublished(),
        );

        return $this->json($data, Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_events_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, SportEventRepository $sportEventRepository): JsonResponse
    {
        $event = $sportEventRepository->findPublishedWithOutcomes($id);

        if (!$event) {
            return $this->json(
                ['error' => 'Événement introuvable ou non publié.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        return $this->json(EventDetailApiDto::fromEntity($event)->toArray(), Response::HTTP_OK);
    }
}
