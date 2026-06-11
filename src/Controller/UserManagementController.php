<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Repository\UtilisateurRepository;
use App\Security\Voter\UserVoter;
use App\Service\ResponsibleGamingService;
use App\Service\StatisticsService;
use App\Service\WalletService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/users')]
#[IsGranted('ROLE_ADMIN')]
class UserManagementController extends AbstractController
{
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(Request $request, UtilisateurRepository $utilisateurRepository, StatisticsService $statisticsService): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $search = (string) $request->query->get('search', '');
        $total = $utilisateurRepository->countFiltered($search);
        $pages = max(1, (int) ceil($total / 10));

        return $this->render('user_management/index.html.twig', [
            'users' => $utilisateurRepository->findPaginated($page, 10, $search),
            'currentPage' => $page,
            'totalPages' => $pages,
            'search' => $search,
            'stats' => $statisticsService->getUserRoleStats(),
        ]);
    }

    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        WalletService $walletService,
        ResponsibleGamingService $responsibleGamingService,
    ): Response {
        $user = new Utilisateur();
        $form = $this->createForm(UtilisateurType::class, $user, [
            'require_password' => true,
            'validation_groups' => ['Default', 'create'],
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($plainPassword = $form->get('plainPassword')->getData()) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $user->setIsVerified(true);
            $entityManager->persist($user);
            $walletService->createWallet($user);
            $responsibleGamingService->createDefaultLimits($user);
            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur créé avec succès.');

            return $this->redirectToRoute('app_user_index');
        }

        return $this->render('user_management/new.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Utilisateur $user,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $this->denyAccessUnlessGranted(UserVoter::EDIT, $user);

        $form = $this->createForm(UtilisateurType::class, $user, [
            'require_password' => false,
            'validation_groups' => ['Default', 'edit'],
            'show_status_fields' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Utilisateur $currentAdmin */
            $currentAdmin = $this->getUser();

            if ($user->getId() === $currentAdmin->getId()) {
                if (!\in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                    $user->setRoles(['ROLE_ADMIN']);
                    $this->addFlash('warning', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
                }
                if ($user->isSuspended()) {
                    $user->setIsSuspended(false);
                    $this->addFlash('warning', 'Vous ne pouvez pas suspendre votre propre compte.');
                }
            }

            if ($plainPassword = $form->get('plainPassword')->getData()) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur modifié avec succès.');

            return $this->redirectToRoute('app_user_index');
        }

        return $this->render('user_management/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/suspend', name: 'app_user_suspend', methods: ['POST'])]
    public function suspend(Request $request, Utilisateur $user, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserVoter::SUSPEND, $user);

        if ($this->isCsrfTokenValid('suspend'.$user->getId(), $request->request->get('_token'))) {
            $user->setIsSuspended(true);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Le compte de %s %s a été suspendu.', $user->getFirstname(), $user->getLastname()));
        }

        return $this->redirectToRoute('app_user_index');
    }

    #[Route('/{id}/reactivate', name: 'app_user_reactivate', methods: ['POST'])]
    public function reactivate(Request $request, Utilisateur $user, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserVoter::EDIT, $user);

        if ($this->isCsrfTokenValid('reactivate'.$user->getId(), $request->request->get('_token'))) {
            $user->setIsSuspended(false);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Le compte de %s %s a été réactivé.', $user->getFirstname(), $user->getLastname()));
        }

        return $this->redirectToRoute('app_user_index');
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, Utilisateur $user, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserVoter::DELETE, $user);

        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'Utilisateur supprimé avec succès.');
        }

        return $this->redirectToRoute('app_user_index');
    }
}
