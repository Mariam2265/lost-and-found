<?php

namespace App\Entity;

use App\Repository\ItemMatchRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ItemMatchRepository::class)]
#[ORM\Table(name: 'item_match')]
#[ORM\UniqueConstraint(name: 'uniq_match_pair', columns: ['lost_item_id', 'found_item_id'])]
class ItemMatch
{
    public const STATUS_SUGGESTED = 'suggested';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_DISMISSED = 'dismissed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Item $lostItem = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Item $foundItem = null;

    #[ORM\Column]
    private int $score = 0;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_SUGGESTED;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getLostItem(): ?Item { return $this->lostItem; }
    public function setLostItem(Item $lostItem): static { $this->lostItem = $lostItem; return $this; }

    public function getFoundItem(): ?Item { return $this->foundItem; }
    public function setFoundItem(Item $foundItem): static { $this->foundItem = $foundItem; return $this; }

    public function getScore(): int { return $this->score; }
    public function setScore(int $score): static { $this->score = $score; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}