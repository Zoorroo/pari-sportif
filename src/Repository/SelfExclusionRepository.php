<?php

namespace App\Repository;

use App\Entity\SelfExclusion;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SelfExclusion>
 */
class SelfExclusionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SelfExclusion::class);
    }

    public function findActiveForUser(Utilisateur $user): ?SelfExclusion
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.user = :user')
            ->andWhere('s.endDate > :now')
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTimeImmutable('today'))
            ->orderBy('s.endDate', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
