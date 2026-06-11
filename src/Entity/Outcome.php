<?php

namespace App\Entity;

use App\Repository\OutcomeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OutcomeRepository::class)]
class Outcome
{
    public const DEFAULT_ODDS = '1.50';
    public const MIN_ODDS = '1.10';
    public const MAX_ODDS = '5.00';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le libellé de l\'issue est obligatoire.')]
    private ?string $label = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $currentOdds = self::DEFAULT_ODDS;

    #[ORM\ManyToOne(inversedBy: 'outcomes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?SportEvent $sportEvent = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getCurrentOdds(): string
    {
        return $this->currentOdds;
    }

    public function setCurrentOdds(string $currentOdds): static
    {
        $this->currentOdds = $currentOdds;

        return $this;
    }

    public function getSportEvent(): ?SportEvent
    {
        return $this->sportEvent;
    }

    public function setSportEvent(?SportEvent $sportEvent): static
    {
        $this->sportEvent = $sportEvent;

        return $this;
    }
}
