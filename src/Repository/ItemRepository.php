<?php

namespace App\Repository;

use App\Entity\Item;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Item>
 */
class ItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Item::class);
    }

    //    /**
    //     * @return Item[] Returns an array of Item objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('i.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Item
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

public function search(?string $q = null, ?string $status = null, ?int $categoryId = null, bool $hideResolved = false, bool $approvedOnly = false, ?int $locationId = null): array
{
    $qb = $this->createQueryBuilder('i')
        ->leftJoin('i.category', 'c')->addSelect('c')
        ->leftJoin('i.location', 'l')->addSelect('l')
        ->orderBy('i.createdAt', 'DESC');

    if ($q) {
        $qb->andWhere('i.title LIKE :q OR i.description LIKE :q OR l.name LIKE :q')
           ->setParameter('q', '%' . $q . '%');
    }
    if ($status) {
        $qb->andWhere('i.status = :status')->setParameter('status', $status);
    }
    if ($categoryId) {
        $qb->andWhere('c.id = :cat')->setParameter('cat', $categoryId);
    }
    if ($locationId) {
        $qb->andWhere('l.id = :loc')->setParameter('loc', $locationId);
    }
    if ($hideResolved) {
        $qb->andWhere('i.resolved = false');
    }
    if ($approvedOnly) {
        $qb->andWhere("i.reviewStatus = 'approved'");
    }

    return $qb->getQuery()->getResult();
}
    }
