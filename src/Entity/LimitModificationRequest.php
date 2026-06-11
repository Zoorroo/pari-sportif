<?php

namespace App\Entity;

use App\Enum\LimitType;
use App\Repository\LimitModificationRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LimitModificationRequestRepository::class)]
class LimitModificationRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $user = null;

    #[ORM\Column(length: 30, enumType: LimitType::class)]
    private ?LimitType $limitType = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    private ?string $oldValue = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    private ?string $newValue = null;

    #[ORM\Column]
    private \DateTimeImmutable $requestedAt;

    #[ORM\Column]
    private \DateTimeImmutable $effectiveAt;

    #[ORM\Column]
    private bool $applied = false;

    public function __construct()
    {
        $this->requestedAt = new \DateTimeImmutable();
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

    public function getLimitType(): ?LimitType
    {
        return $this->limitType;
    }

    public function setLimitType(LimitType $limitType): static
    {
        $this->limitType = $limitType;

        return $this;
    }

    public function getOldValue(): ?string
    {
        return $this->oldValue;
    }

    public function setOldValue(?string $oldValue): static
    {
        $this->oldValue = $oldValue;

        return $this;
    }

    public function getNewValue(): ?string
    {
        return $this->newValue;
    }

    public function setNewValue(?string $newValue): static
    {
        $this->newValue = $newValue;

        return $this;
    }

    public function getRequestedAt(): \DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function getEffectiveAt(): \DateTimeImmutable
    {
        return $this->effectiveAt;
    }

    public function setEffectiveAt(\DateTimeImmutable $effectiveAt): static
    {
        $this->effectiveAt = $effectiveAt;

        return $this;
    }

    public function isApplied(): bool
    {
        return $this->applied;
    }

    public function setApplied(bool $applied): static
    {
        $this->applied = $applied;

        return $this;
    }
}
