<?php

namespace App\Repository;

use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SportEvent>
 */
class SportEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SportEvent::class);
    }

    /** @return list<SportEvent> */
    public function findPaginated(
        int $page = 1,
        int $limit = 10,
        ?SportEventStatus $status = null,
        string $search = '',
    ): array {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.outcomes', 'o')
            ->addSelect('o')
            ->orderBy('e.startDate', 'ASC');

        if ($status) {
            $qb->andWhere('e.status = :status')->setParameter('status', $status);
        }

        if ('' !== $search) {
            $qb->andWhere('e.name LIKE :search OR e.sport LIKE :search OR e.participants LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        return $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countFiltered(?SportEventStatus $status = null, string $search = ''): int
    {
        $qb = $this->createQueryBuilder('e')
            ->select('COUNT(e.id)');

        if ($status) {
            $qb->andWhere('e.status = :status')->setParameter('status', $status);
        }

        if ('' !== $search) {
            $qb->andWhere('e.name LIKE :search OR e.sport LIKE :search OR e.participants LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @return list<SportEvent> */
    public function findPublishedPaginated(int $page = 1, int $limit = 10): array
    {
        return $this->findPaginated($page, $limit, SportEventStatus::PUBLIE);
    }

    public function countPublished(): int
    {
        return $this->countFiltered(SportEventStatus::PUBLIE);
    }

    /** @return list<SportEvent> */
    public function findAllPublished(): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.outcomes', 'o')
            ->addSelect('o')
            ->andWhere('e.status = :status')
            ->setParameter('status', SportEventStatus::PUBLIE)
            ->orderBy('e.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findPublishedWithOutcomes(int $id): ?SportEvent
    {
        $event = $this->createQueryBuilder('e')
            ->leftJoin('e.outcomes', 'o')
            ->addSelect('o')
            ->andWhere('e.id = :id')
            ->andWhere('e.status = :status')
            ->setParameter('id', $id)
            ->setParameter('status', SportEventStatus::PUBLIE)
            ->getQuery()
            ->getOneOrNullResult();

        return $event instanceof SportEvent ? $event : null;
    }
}
