<?php

namespace App\Service;

use App\Repository\ClaimRepository;
use App\Repository\ItemRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class StatisticsService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ItemRepository $items,
        private ClaimRepository $claims,
        private UserRepository $users,
    ) {
    }

    public function all(): array
    {
        return [
            'summary' => $this->summary(),
            'charts' => [
                'month' => $this->byMonth(6),
                'type' => [
                    $this->items->count(['status' => 'lost', 'reviewStatus' => 'approved']),
                    $this->items->count(['status' => 'found', 'reviewStatus' => 'approved']),
                ],
                'category' => $this->grouped(
                    'SELECT c.name AS label, COUNT(i.id) AS total
                     FROM App\Entity\Item i JOIN i.category c
                     WHERE i.reviewStatus = :r
                     GROUP BY c.id, c.name
                     ORDER BY total DESC',
                    ['r' => 'approved'],
                    8
                ),
                'places' => $this->grouped(
                    'SELECT l.name AS label, COUNT(i.id) AS total
                     FROM App\Entity\Item i JOIN i.location l
                     WHERE i.reviewStatus = :r
                     GROUP BY l.id, l.name
                     ORDER BY total DESC',
                    ['r' => 'approved'],
                    5
                ),
                'claims' => [
                    $this->claims->count(['status' => 'pending']),
                    $this->claims->count(['status' => 'approved']),
                    $this->claims->count(['status' => 'rejected']),
                ],
                'review' => [
                    $this->items->count(['reviewStatus' => 'pending']),
                    $this->items->count(['reviewStatus' => 'approved']),
                    $this->items->count(['reviewStatus' => 'rejected']),
                ],
            ],
        ];
    }

    private function summary(): array
    {
        $published = $this->items->count(['reviewStatus' => 'approved']);
        $returned = $this->items->count(['reviewStatus' => 'approved', 'resolved' => true]);

        return [
            'published' => $published,
            'returned' => $returned,
            'recoveryRate' => $published > 0 ? (int) round($returned / $published * 100) : 0,
            'pendingItems' => $this->items->count(['reviewStatus' => 'pending']),
            'pendingClaims' => $this->claims->count(['status' => 'pending']),
            'members' => $this->users->count([]),
        ];
    }

    /** Number of published reports per month, split by type (lost / found). */
    private function byMonth(int $months): array
    {
        $start = (new \DateTimeImmutable('first day of this month 00:00:00'))
            ->modify('-' . ($months - 1) . ' months');

        $buckets = [];
        for ($i = 0; $i < $months; ++$i) {
            $buckets[$start->modify('+' . $i . ' months')->format('Y-m')] = ['lost' => 0, 'found' => 0];
        }

        $rows = $this->em->createQuery(
            'SELECT i.createdAt AS createdAt, i.status AS status
             FROM App\Entity\Item i
             WHERE i.createdAt >= :start AND i.reviewStatus = :r'
        )
            ->setParameter('start', $start)
            ->setParameter('r', 'approved')
            ->getArrayResult();

        foreach ($rows as $row) {
            $key = $row['createdAt']->format('Y-m');
            if (isset($buckets[$key], $buckets[$key][$row['status']])) {
                ++$buckets[$key][$row['status']];
            }
        }

        return [
            'labels' => array_map(
                fn (string $key) => \DateTimeImmutable::createFromFormat('Y-m-d', $key . '-01')->format('M Y'),
                array_keys($buckets)
            ),
            'lost' => array_column($buckets, 'lost'),
            'found' => array_column($buckets, 'found'),
        ];
    }

    private function grouped(string $dql, array $params = [], int $limit = 0): array
    {
        $query = $this->em->createQuery($dql)->setParameters($params);
        if ($limit > 0) {
            $query->setMaxResults($limit);
        }
        $rows = $query->getArrayResult();

        return [
            'labels' => array_column($rows, 'label'),
            'values' => array_map('intval', array_column($rows, 'total')),
        ];
    }
}