<?php

namespace App\Repository;

use App\Entity\LimitModificationRequest;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LimitModificationRequest>
 */
class LimitModificationRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LimitModificationRequest::class);
    }

    /** @return list<LimitModificationRequest> */
    public function findPendingForUser(Utilisateur $user): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user')
            ->andWhere('r.applied = false')
            ->setParameter('user', $user)
            ->orderBy('r.effectiveAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<LimitModificationRequest> */
    public function findReadyToApply(): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.applied = false')
            ->andWhere('r.effectiveAt <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult();
    }
}
