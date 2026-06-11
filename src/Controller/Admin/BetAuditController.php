<?php

namespace App\Controller\Admin;

use App\Enum\BetStatus;
use App\Repository\BetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/bets')]
#[IsGranted('ROLE_ADMIN')]
class BetAuditController extends AbstractController
{
    private const PER_PAGE = 15;

    #[Route('', name: 'app_admin_bet_index')]
    public function index(Request $request, BetRepository $betRepository): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $statusFilter = $request->query->get('status');
        $status = \is_string($statusFilter) && '' !== $statusFilter
            ? BetStatus::tryFrom($statusFilter)
            : null;
        $search = $request->query->get('q');

        $total = $betRepository->countAll($status, \is_string($search) ? $search : null);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        return $this->render('admin/bet/index.html.twig', [
            'bets' => $betRepository->findAllPaginated($page, self::PER_PAGE, $status, \is_string($search) ? $search : null),
            'currentPage' => $page,
            'totalPages' => $pages,
            'total' => $total,
            'statusFilter' => $status?->value,
            'search' => \is_string($search) ? $search : '',
            'statuses' => BetStatus::cases(),
        ]);
    }
}
