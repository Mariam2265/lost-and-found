<?php

namespace App\Service;

use App\Entity\Item;
use App\Entity\ItemMatch;
use App\Repository\ItemMatchRepository;
use App\Repository\ItemRepository;
use Doctrine\ORM\EntityManagerInterface;

class MatchingService
{
    /** Minimum score (out of 100) to create a match. */
    private const MIN_SCORE = 60;

    private const STOP_WORDS = [
        'the', 'and', 'with', 'for', 'was', 'were', 'has', 'have', 'that', 'this', 'from', 'near',
        'lost', 'found', 'item', 'les', 'des', 'une', 'avec', 'dans', 'sur', 'pour', 'est', 'pas', 'que', 'qui',
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private ItemRepository $items,
        private ItemMatchRepository $matches,
        private NotificationService $notifier,
    ) {
    }

    /**
     * Looks for matches for one published item. Returns the number of NEW matches.
     */
    public function matchFor(Item $item): int
    {
        if (!$item->isApproved() || $item->isResolved()) {
            return 0;
        }

        $isLost = $item->getStatus() === Item::STATUS_LOST;

        $candidates = $this->items->findBy([
            'status' => $isLost ? Item::STATUS_FOUND : Item::STATUS_LOST,
            'reviewStatus' => Item::REVIEW_APPROVED,
            'resolved' => false,
            'category' => $item->getCategory(),
        ]);

        $created = 0;
        foreach ($candidates as $other) {
            $lost = $isLost ? $item : $other;
            $found = $isLost ? $other : $item;

            if ($this->matches->findOne($lost, $found)) {
                continue;
            }

            $score = $this->score($lost, $found);
            if ($score < self::MIN_SCORE) {
                continue;
            }

            $match = new ItemMatch();
            $match->setLostItem($lost)->setFoundItem($found)->setScore($score);
            $this->em->persist($match);
            $this->notifyOwners($match);
            ++$created;
        }

        $this->em->flush();

        return $created;
    }

    /** Checks every published lost item against the found items. */
    public function scanAll(): int
    {
        $total = 0;
        $lostItems = $this->items->findBy([
            'status' => Item::STATUS_LOST,
            'reviewStatus' => Item::REVIEW_APPROVED,
            'resolved' => false,
        ]);
        foreach ($lostItems as $lost) {
            $total += $this->matchFor($lost);
        }

        return $total;
    }

    public function score(Item $lost, Item $found): int
    {
        $score = 0;

        if ($lost->getCategory()?->getId() === $found->getCategory()?->getId()) {
            $score += 30;
        }
        if ($lost->getLocation()?->getId() === $found->getLocation()?->getId()) {
            $score += 20;
        }

        $days = abs((int) $lost->getEventDate()->diff($found->getEventDate())->format('%a'));
        $score += match (true) {
            $days <= 3 => 20,
            $days <= 7 => 15,
            $days <= 30 => 8,
            default => 0,
        };

        $score += (int) round($this->textSimilarity($lost, $found) * 30);

        return min(100, $score);
    }

    private function tokens(Item $item): array
    {
        $text = mb_strtolower($item->getTitle() . ' ' . $item->getDescription());
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $text, $words);

        return array_values(array_diff(array_unique($words[0]), self::STOP_WORDS));
    }

    private function textSimilarity(Item $a, Item $b): float
    {
        $ta = $this->tokens($a);
        $tb = $this->tokens($b);
        if (!$ta || !$tb) {
            return 0.0;
        }

        $common = count(array_intersect($ta, $tb));
        $union = count(array_unique(array_merge($ta, $tb)));
        $smallest = min(count($ta), count($tb));

        // Average of the Jaccard index and the overlap coefficient.
        return min(1.0, ($common / $union) * 0.5 + ($common / $smallest) * 0.5);
    }

    private function notifyOwners(ItemMatch $match): void
    {
        $lost = $match->getLostItem();
        $found = $match->getFoundItem();

        $this->notifier->notify(
            $lost->getOwner(),
            sprintf('Possible match for your lost item "%s": a similar found item was published (%d%% match).', $lost->getTitle(), $match->getScore()),
            'app_my_report_matches',
            ['id' => $lost->getId()],
            'match'
        );
        $this->notifier->notify(
            $found->getOwner(),
            sprintf('Possible owner for the item you found, "%s": a similar lost item was published (%d%% match).', $found->getTitle(), $match->getScore()),
            'app_my_report_matches',
            ['id' => $found->getId()],
            'match'
        );
    }
}