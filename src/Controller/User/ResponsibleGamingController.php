<?php

namespace App\Controller\User;

use App\Entity\Utilisateur;
use App\Form\GamingLimitsType;
use App\Form\SelfExclusionFormType;
use App\Service\ResponsibleGamingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/responsible-gaming')]
#[IsGranted('ROLE_USER')]
class ResponsibleGamingController extends AbstractController
{
    #[Route('/limits', name: 'app_responsible_gaming_limits')]
    public function limits(Request $request, ResponsibleGamingService $responsibleGamingService): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();
        $limits = $user->getGamingLimits();

        if (!$limits) {
            $limits = $responsibleGamingService->createDefaultLimits($user);
            $responsibleGamingService->updateLimits($limits);
        }

        $previous = $responsibleGamingService->snapshotLimits($limits);
        $form = $this->createForm(GamingLimitsType::class, $limits);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $messages = $responsibleGamingService->processLimitChanges($limits, $previous);
            foreach ($messages as $message) {
                $this->addFlash('info', $message);
            }
            if ([] === $messages) {
                $this->addFlash('success', 'Aucune modification détectée.');
            }

            return $this->redirectToRoute('app_responsible_gaming_limits');
        }

        return $this->render('user/responsible_gaming/limits.html.twig', [
            'limitsForm' => $form,
            'usage' => $responsibleGamingService->getDepositUsage($user),
            'pendingRequests' => $responsibleGamingService->getPendingLimitRequests($user),
        ]);
    }

    #[Route('/self-exclusion', name: 'app_responsible_gaming_self_exclusion')]
    public function selfExclusion(Request $request, ResponsibleGamingService $responsibleGamingService): Response
    {
        /** @var Utilisateur $user */
        $user = $this->getUser();

        if ($responsibleGamingService->isSelfExcluded($user)) {
            $exclusion = $responsibleGamingService->getActiveSelfExclusion($user);
            $this->addFlash('warning', sprintf('Vous êtes déjà auto-exclu jusqu\'au %s.', $exclusion?->getEndDate()->format('d/m/Y')));

            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(SelfExclusionFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \DateTimeImmutable $endDate */
            $endDate = $form->get('endDate')->getData();
            $responsibleGamingService->createSelfExclusion($user, $endDate);

            $this->addFlash('warning', sprintf(
                'Auto-exclusion activée jusqu\'au %s. Vous allez être déconnecté.',
                $endDate->format('d/m/Y')
            ));

            return $this->redirectToRoute('app_logout');
        }

        return $this->render('user/responsible_gaming/self_exclusion.html.twig', [
            'form' => $form,
        ]);
    }
}
