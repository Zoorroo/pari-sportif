<?php

namespace App\Entity;

use App\Repository\GamingLimitsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GamingLimitsRepository::class)]
class GamingLimits
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'gamingLimits')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $owner = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le plafond de dépôt quotidien doit être positif ou nul.')]
    private ?string $dailyDepositLimit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le plafond de dépôt hebdomadaire doit être positif ou nul.')]
    private ?string $weeklyDepositLimit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le plafond de mise quotidien doit être positif ou nul.')]
    private ?string $dailyBetLimit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le plafond de mise hebdomadaire doit être positif ou nul.')]
    private ?string $weeklyBetLimit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?Utilisateur
    {
        return $this->owner;
    }

    public function setOwner(Utilisateur $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getDailyDepositLimit(): ?string
    {
        return $this->dailyDepositLimit;
    }

    public function setDailyDepositLimit(?string $dailyDepositLimit): static
    {
        $this->dailyDepositLimit = $dailyDepositLimit;

        return $this;
    }

    public function getWeeklyDepositLimit(): ?string
    {
        return $this->weeklyDepositLimit;
    }

    public function setWeeklyDepositLimit(?string $weeklyDepositLimit): static
    {
        $this->weeklyDepositLimit = $weeklyDepositLimit;

        return $this;
    }

    public function getDailyBetLimit(): ?string
    {
        return $this->dailyBetLimit;
    }

    public function setDailyBetLimit(?string $dailyBetLimit): static
    {
        $this->dailyBetLimit = $dailyBetLimit;

        return $this;
    }

    public function getWeeklyBetLimit(): ?string
    {
        return $this->weeklyBetLimit;
    }

    public function setWeeklyBetLimit(?string $weeklyBetLimit): static
    {
        $this->weeklyBetLimit = $weeklyBetLimit;

        return $this;
    }
}
