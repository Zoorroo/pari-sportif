<?php

namespace App\Controller\User;

use App\Entity\Utilisateur;
use App\Form\DepositFormType;
use App\Service\WalletService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/wallet')]
#[IsGranted('ROLE_USER')]
class WalletController extends AbstractController
{
    #[Route('', name: 'app_wallet_index')]
    public function index(Request $request, WalletService $walletService): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        $page = max(1, (int) $request->query->get('page', 1));

        $depositForm = $this->createForm(DepositFormType::class);
        $depositForm->handleRequest($request);

        if ($depositForm->isSubmitted() && $depositForm->isValid()) {
            try {
                $amount = $depositForm->get('amount')->getData();
                $walletService->deposit($user, number_format((float) $amount, 2, '.', ''));
                $this->addFlash('success', 'Dépôt effectué avec succès.');
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute('app_wallet_index', ['page' => $page]);
        }

        return $this->render('user/wallet/index.html.twig', [
            'balance' => $walletService->getBalance($user),
            'history' => $walletService->getTransactionHistory($user, $page),
            'depositForm' => $depositForm,
        ]);
    }
}
