<?php

namespace App\Controller\Manager;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use App\Form\SettleEventFormType;
use App\Form\SportEventType;
use App\Repository\SportEventRepository;
use App\Security\Voter\SportEventVoter;
use App\Service\SportEventService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/events')]
#[IsGranted('ROLE_MANAGER')]
class SportEventController extends AbstractController
{
    #[Route('', name: 'app_manager_event_index')]
    public function index(Request $request, SportEventRepository $repository): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $search = (string) $request->query->get('search', '');
        $statusFilter = $request->query->get('status');
        $status = $statusFilter ? SportEventStatus::tryFrom((string) $statusFilter) : null;

        $total = $repository->countFiltered($status, $search);
        $pages = max(1, (int) ceil($total / 10));

        return $this->render('manager/event/index.html.twig', [
            'events' => $repository->findPaginated($page, 10, $status, $search),
            'currentPage' => $page,
            'totalPages' => $pages,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'statuses' => SportEventStatus::cases(),
        ]);
    }

    #[Route('/new', name: 'app_manager_event_new')]
    public function new(Request $request, SportEventService $sportEventService): Response
    {
        $event = new SportEvent();
        $event->addOutcome(new Outcome());
        $event->addOutcome(new Outcome());
        $event->addOutcome(new Outcome());

        $form = $this->createForm(SportEventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $sportEventService->create($event, $form->get('imageFile')->getData());
                $this->addFlash('success', 'Événement créé en brouillon.');

                return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('manager/event/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_manager_event_show', requirements: ['id' => '\d+'])]
    public function show(SportEvent $event): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::VIEW, $event);

        return $this->render('manager/event/show.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_manager_event_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::EDIT, $event);

        $form = $this->createForm(SportEventType::class, $event, [
            'allow_outcome_changes' => SportEventStatus::BROUILLON === $event->getStatus(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $sportEventService->save($event, $form->get('imageFile')->getData());
                $this->addFlash('success', 'Événement mis à jour.');

                return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('manager/event/edit.html.twig', [
            'event' => $event,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_manager_event_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::DELETE, $event);

        if ($this->isCsrfTokenValid('delete'.$event->getId(), $request->request->get('_token'))) {
            try {
                $sportEventService->delete($event);
                $this->addFlash('success', 'Événement supprimé.');
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_manager_event_index');
    }

    #[Route('/{id}/publish', name: 'app_manager_event_publish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function publish(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::PUBLISH, $event);

        if ($this->isCsrfTokenValid('publish'.$event->getId(), $request->request->get('_token'))) {
            try {
                $sportEventService->publish($event);
                $this->addFlash('success', 'Événement publié. Les paris sont ouverts.');
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
    }

    #[Route('/{id}/close', name: 'app_manager_event_close', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function close(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::CLOSE, $event);

        if ($this->isCsrfTokenValid('close'.$event->getId(), $request->request->get('_token'))) {
            try {
                $sportEventService->close($event);
                $this->addFlash('success', 'Les paris sont fermés pour cet événement.');
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
    }

    #[Route('/{id}/settle', name: 'app_manager_event_settle', requirements: ['id' => '\d+'])]
    public function settle(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::SETTLE, $event);

        $form = $this->createForm(SettleEventFormType::class, null, ['event' => $event]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var Outcome $winner */
                $winner = $form->get('winningOutcome')->getData();
                $count = $sportEventService->settle($event, $winner);
                $this->addFlash('success', sprintf('Événement clôturé. %d pari(s) traité(s).', $count));

                return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('manager/event/settle.html.twig', [
            'event' => $event,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_manager_event_cancel', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function cancel(Request $request, SportEvent $event, SportEventService $sportEventService): Response
    {
        $this->denyAccessUnlessGranted(SportEventVoter::CANCEL, $event);

        if ($this->isCsrfTokenValid('cancel'.$event->getId(), $request->request->get('_token'))) {
            try {
                $count = $sportEventService->cancel($event);
                $this->addFlash('success', sprintf('Événement annulé. %d pari(s) remboursé(s).', $count));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_manager_event_show', ['id' => $event->getId()]);
    }
}
