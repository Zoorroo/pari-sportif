<?php

namespace App\Repository;

use App\Entity\Bet;
use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Entity\Utilisateur;
use App\Enum\BetStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Bet>
 */
class BetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bet::class);
    }

    /** @return list<Bet> */
    public function findByUserPaginated(Utilisateur $user, int $page = 1, int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.sportEvent', 'e')->addSelect('e')
            ->leftJoin('b.outcome', 'o')->addSelect('o')
            ->andWhere('b.user = :user')
            ->setParameter('user', $user)
            ->orderBy('b.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByUser(Utilisateur $user): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumBetsSince(Utilisateur $user, \DateTimeImmutable $since): string
    {
        $result = $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->andWhere('b.user = :user')
            ->andWhere('b.createdAt >= :since')
            ->andWhere('b.status != :cancelled')
            ->setParameter('user', $user)
            ->setParameter('since', $since)
            ->setParameter('cancelled', BetStatus::ANNULE)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }

    public function sumAmountByEvent(SportEvent $event): string
    {
        $result = $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->andWhere('b.sportEvent = :event')
            ->andWhere('b.status = :status')
            ->setParameter('event', $event)
            ->setParameter('status', BetStatus::EN_ATTENTE)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }

    /** @return list<Bet> */
    public function findPendingByEvent(SportEvent $event): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')->addSelect('u')
            ->leftJoin('b.outcome', 'o')->addSelect('o')
            ->andWhere('b.sportEvent = :event')
            ->andWhere('b.status = :status')
            ->setParameter('event', $event)
            ->setParameter('status', BetStatus::EN_ATTENTE)
            ->getQuery()
            ->getResult();
    }

    public function sumAmountByOutcome(Outcome $outcome): string
    {
        $result = $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->andWhere('b.outcome = :outcome')
            ->andWhere('b.status = :status')
            ->setParameter('outcome', $outcome)
            ->setParameter('status', BetStatus::EN_ATTENTE)
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $result, 2, '.', '');
    }

    /** @return list<Bet> */
    public function findAllPaginated(int $page, int $limit, ?BetStatus $status = null, ?string $search = null): array
    {
        $qb = $this->createAuditQueryBuilder($status, $search);

        return $qb
            ->orderBy('b.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAll(?BetStatus $status = null, ?string $search = null): int
    {
        return (int) $this->createAuditQueryBuilder($status, $search)
            ->select('COUNT(b.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function createAuditQueryBuilder(?BetStatus $status, ?string $search): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')->addSelect('u')
            ->leftJoin('b.sportEvent', 'e')->addSelect('e')
            ->leftJoin('b.outcome', 'o')->addSelect('o');

        if (null !== $status) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $status);
        }

        if (null !== $search && '' !== trim($search)) {
            $qb->andWhere('u.email LIKE :search OR u.firstname LIKE :search OR u.lastname LIKE :search OR e.name LIKE :search')
                ->setParameter('search', '%'.trim($search).'%');
        }

        return $qb;
    }
}
