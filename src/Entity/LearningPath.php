<?php

namespace App\Entity;

use App\Repository\LearningPathRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LearningPathRepository::class)]
class LearningPath
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\Column(length: 40)]
    private string $targetLevel = 'intermediaire';

    #[ORM\Column]
    #[Assert\Positive]
    private int $estimatedHours = 6;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roadmapSteps = [];

    /** @var Collection<int, Offer> */
    #[ORM\ManyToMany(targetEntity: Offer::class, inversedBy: 'learningPaths')]
    #[ORM\JoinTable(name: 'learning_path_offer')]
    private Collection $offers;

    public function __construct()
    {
        $this->offers = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = trim($title); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getTargetLevel(): string { return $this->targetLevel; }
    public function setTargetLevel(string $targetLevel): static { $this->targetLevel = $targetLevel; return $this; }
    public function getEstimatedHours(): int { return $this->estimatedHours; }
    public function setEstimatedHours(int $estimatedHours): static { $this->estimatedHours = $estimatedHours; return $this; }
    public function getRoadmapSteps(): array { return $this->roadmapSteps; }
    public function setRoadmapSteps(array $roadmapSteps): static { $this->roadmapSteps = $roadmapSteps; return $this; }

    /** @return Collection<int, Offer> */
    public function getOffers(): Collection { return $this->offers; }
    public function addOffer(Offer $offer): static
    {
        if (!$this->offers->contains($offer)) {
            $this->offers->add($offer);
        }
        return $this;
    }
    public function removeOffer(Offer $offer): static
    {
        $this->offers->removeElement($offer);
        return $this;
    }
}
