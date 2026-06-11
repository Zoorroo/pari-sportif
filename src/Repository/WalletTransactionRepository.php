<?php

namespace App\Repository;

use App\Entity\Wallet;
use App\Entity\WalletTransaction;
use App\Enum\WalletTransactionType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WalletTransaction>
 */
class WalletTransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WalletTransaction::class);
    }

    /** @return list<WalletTransaction> */
    public function findByWalletPaginated(Wallet $wallet, int $page = 1, int $limit = 10): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.wallet = :wallet')
            ->setParameter('wallet', $wallet)
            ->orderBy('t.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByWallet(Wallet $wallet): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.wallet = :wallet')
            ->setParameter('wallet', $wallet)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumDepositsSince(Wallet $wallet, \DateTimeImmutable $since): string
    {
        $result = $this->createQueryBuilder('t')
            ->select('COALESCE(SUM(t.amount), 0)')
            ->andWhere('t.wallet = :wallet')
            ->andWhere('t.type = :type')
            ->andWhere('t.createdAt >= :since')
            ->setParameter('wallet', $wallet)
            ->setParameter('type', WalletTransactionType::DEPOT)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }
}
