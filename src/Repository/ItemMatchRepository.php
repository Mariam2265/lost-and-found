<?php

namespace App\Repository;

use App\Entity\Item;
use App\Entity\ItemMatch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class ItemMatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ItemMatch::class);
    }

    public function findOne(Item $lost, Item $found): ?ItemMatch
    {
        return $this->findOneBy(['lostItem' => $lost, 'foundItem' => $found]);
    }

    /** Matches that are still useful: not dismissed, both items published and not returned. */
    private function activeQb(): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->join('m.lostItem', 'l')->addSelect('l')
            ->join('m.foundItem', 'f')->addSelect('f')
            ->andWhere('m.status != :dismissed')->setParameter('dismissed', ItemMatch::STATUS_DISMISSED)
            ->andWhere('l.resolved = false')
            ->andWhere('f.resolved = false')
            ->andWhere("l.reviewStatus = 'approved'")
            ->andWhere("f.reviewStatus = 'approved'");
    }

    public function findActive(): array
    {
        return $this->activeQb()->orderBy('m.score', 'DESC')->getQuery()->getResult();
    }

    public function findActiveForItem(Item $item): array
    {
        return $this->activeQb()
            ->andWhere('(m.lostItem = :item OR m.foundItem = :item)')
            ->setParameter('item', $item)
            ->orderBy('m.score', 'DESC')
            ->getQuery()
            ->getResult();
    }
}