<?php

namespace App\Entity;

use App\Repository\AvailabilityRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AvailabilityRepository::class)]
class Availability
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Offer::class, inversedBy: 'availabilities')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offer $offer = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $startAt = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'startAt', message: 'La fin doit être postérieure au début.')]
    private ?\DateTimeImmutable $endAt = null;

    #[ORM\Column]
    private bool $isBooked = false;

    public function getId(): ?int { return $this->id; }
    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(Offer $offer): static { $this->offer = $offer; return $this; }
    public function getStartAt(): ?\DateTimeImmutable { return $this->startAt; }
    public function setStartAt(\DateTimeImmutable $startAt): static { $this->startAt = $startAt; return $this; }
    public function getEndAt(): ?\DateTimeImmutable { return $this->endAt; }
    public function setEndAt(\DateTimeImmutable $endAt): static { $this->endAt = $endAt; return $this; }
    public function isBooked(): bool { return $this->isBooked; }
    public function setIsBooked(bool $isBooked): static { $this->isBooked = $isBooked; return $this; }

    public function getLabel(): string
    {
        if (!$this->startAt || !$this->endAt) {
            return '';
        }
        return sprintf('%s (%s - %s)', $this->startAt->format('d/m/Y'), $this->startAt->format('H:i'), $this->endAt->format('H:i'));
    }
}
