<?php

namespace App\Entity;

use App\Repository\ClaimRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClaimRepository::class)]
class Claim
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Your name is required.')]
    #[Assert\Length(max: 100)]
    private ?string $claimantName = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Your email is required.')]
    #[Assert\Email(message: 'Enter a valid email.')]
    #[Assert\Length(max: 180)]
    private ?string $claimantEmail = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $claimantPhone = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'The message is required.')]
    #[Assert\Length(min: 10, minMessage: 'Please write at least 10 characters.')]
    #[Assert\Length(max: 2000)]
    private ?string $message = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['pending', 'approved', 'rejected'])]
    private string $status = self::STATUS_PENDING;

    #[ORM\ManyToOne(inversedBy: 'claims')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Item $item = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $claimant = null;

    public function getClaimant(): ?User { return $this->claimant; }
    public function setClaimant(?User $claimant): static { $this->claimant = $claimant; return $this; }
    public function isPending(): bool { return $this->status === self::STATUS_PENDING; }

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getClaimantName(): ?string { return $this->claimantName; }
    public function setClaimantName(string $claimantName): static { $this->claimantName = $claimantName; return $this; }

    public function getClaimantEmail(): ?string { return $this->claimantEmail; }
    public function setClaimantEmail(string $claimantEmail): static { $this->claimantEmail = $claimantEmail; return $this; }

    public function getClaimantPhone(): ?string { return $this->claimantPhone; }
    public function setClaimantPhone(?string $claimantPhone): static { $this->claimantPhone = $claimantPhone; return $this; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(string $message): static { $this->message = $message; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getItem(): ?Item { return $this->item; }
    public function setItem(?Item $item): static { $this->item = $item; return $this; }
}