<?php

namespace App\Entity;

use App\Enum\BetStatus;
use App\Repository\BetRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BetRepository::class)]
class Bet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Utilisateur $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?SportEvent $sportEvent = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Outcome $outcome = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\Positive(message: 'Le montant de la mise doit être supérieur à 0.')]
    private string $amount = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $lockedOdds = '1.50';

    #[ORM\Column(length: 20, enumType: BetStatus::class)]
    private BetStatus $status = BetStatus::EN_ATTENTE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?Utilisateur
    {
        return $this->user;
    }

    public function setUser(Utilisateur $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getSportEvent(): ?SportEvent
    {
        return $this->sportEvent;
    }

    public function setSportEvent(SportEvent $sportEvent): static
    {
        $this->sportEvent = $sportEvent;

        return $this;
    }

    public function getOutcome(): ?Outcome
    {
        return $this->outcome;
    }

    public function setOutcome(Outcome $outcome): static
    {
        $this->outcome = $outcome;

        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getLockedOdds(): string
    {
        return $this->lockedOdds;
    }

    public function setLockedOdds(string $lockedOdds): static
    {
        $this->lockedOdds = $lockedOdds;

        return $this;
    }

    public function getStatus(): BetStatus
    {
        return $this->status;
    }

    public function setStatus(BetStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
