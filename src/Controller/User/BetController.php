<?php

namespace App\Controller\User;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Entity\Utilisateur;
use App\Enum\SportEventStatus;
use App\Form\BetFormType;
use App\Repository\BetRepository;
use App\Security\Voter\BetVoter;
use App\Service\BettingService;
use App\Service\WalletService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BetController extends AbstractController
{
    #[Route('/events/{id}/bet', name: 'app_bet_place', requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function place(
        Request $request,
        SportEvent $event,
        BettingService $bettingService,
        WalletService $walletService,
    ): Response {
        if (SportEventStatus::PUBLIE !== $event->getStatus()) {
            throw $this->createNotFoundException('Les paris ne sont pas ouverts sur cet événement.');
        }

        $canBet = $this->getUser() instanceof Utilisateur
            && $event->getStartDate() > new \DateTimeImmutable();

        $form = null;
        if ($canBet) {
            $form = $this->createForm(BetFormType::class, null, ['event' => $event]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                /** @var Utilisateur $user */
                $user = $this->getUser();
                /** @var Outcome $outcome */
                $outcome = $form->get('outcome')->getData();
                $amount = number_format((float) $form->get('amount')->getData(), 2, '.', '');

                try {
                    $bet = $bettingService->placeBet($user, $event, $outcome, $amount);
                    $this->addFlash('success', sprintf('Pari enregistré ! Mise : %s € à la cote %s.', $amount, $bet->getLockedOdds()));

                    return $this->redirectToRoute('app_bet_index');
                } catch (\InvalidArgumentException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('user/event/show.html.twig', [
            'event' => $event,
            'betForm' => $form,
            'balance' => $this->getUser() ? $walletService->getBalance($this->getUser()) : null,
            'canBet' => $canBet,
        ]);
    }

    #[Route('/bets', name: 'app_bet_index')]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, BetRepository $betRepository): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        $page = max(1, (int) $request->query->get('page', 1));
        $total = $betRepository->countByUser($user);
        $pages = max(1, (int) ceil($total / 10));

        return $this->render('user/bet/index.html.twig', [
            'bets' => $betRepository->findByUserPaginated($user, $page, 10),
            'currentPage' => $page,
            'totalPages' => $pages,
        ]);
    }

    #[Route('/bets/{id}', name: 'app_bet_show', requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function show(\App\Entity\Bet $bet): Response
    {
        $this->denyAccessUnlessGranted(BetVoter::VIEW, $bet);

        return $this->render('user/bet/show.html.twig', [
            'bet' => $bet,
        ]);
    }
}
