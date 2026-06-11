<?php

namespace App\Service;

use App\Enum\BetStatus;
use App\Enum\WalletTransactionType;
use App\Repository\BetRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\WalletRepository;
use App\Repository\WalletTransactionRepository;
use Doctrine\ORM\EntityManagerInterface;

class StatisticsService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UtilisateurRepository $utilisateurRepository,
        private readonly WalletRepository $walletRepository,
        private readonly BetRepository $betRepository,
        private readonly WalletTransactionRepository $walletTransactionRepository,
    ) {
    }

    /** @return array{userCount: int, dormantBalance: string, betVolume: string, ggr: string} */
    public function getDashboardKpis(): array
    {
        return [
            'userCount' => $this->countUsers(),
            'dormantBalance' => $this->sumDormantBalances(),
            'betVolume' => $this->sumBetVolume(),
            'ggr' => $this->calculateGgr(),
        ];
    }

    /** @return array{total: int, admins: int, managers: int, users: int} */
    public function getUserRoleStats(): array
    {
        $all = $this->utilisateurRepository->findAll();

        return [
            'total' => \count($all),
            'admins' => \count(array_filter($all, fn ($u) => \in_array('ROLE_ADMIN', $u->getRoles(), true))),
            'managers' => \count(array_filter($all, fn ($u) => \in_array('ROLE_MANAGER', $u->getRoles(), true) && !\in_array('ROLE_ADMIN', $u->getRoles(), true))),
            'users' => \count(array_filter($all, fn ($u) => !\in_array('ROLE_ADMIN', $u->getRoles(), true) && !\in_array('ROLE_MANAGER', $u->getRoles(), true))),
        ];
    }

    public function countUsers(): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from($this->utilisateurRepository->getClassName(), 'u')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumDormantBalances(): string
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select('COALESCE(SUM(w.balance), 0)')
            ->from($this->walletRepository->getClassName(), 'w')
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }

    public function sumBetVolume(): string
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select('COALESCE(SUM(b.amount), 0)')
            ->from($this->betRepository->getClassName(), 'b')
            ->andWhere('b.status != :cancelled')
            ->setParameter('cancelled', BetStatus::ANNULE)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }

    public function calculateGgr(): string
    {
        $totalStakes = $this->sumBetVolume();

        $gainsPaid = $this->entityManager->createQueryBuilder()
            ->select('COALESCE(SUM(t.amount), 0)')
            ->from($this->walletTransactionRepository->getClassName(), 't')
            ->andWhere('t.type = :type')
            ->setParameter('type', WalletTransactionType::GAIN)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $totalStakes - (float) $gainsPaid, 2, '.', '');
    }
}
