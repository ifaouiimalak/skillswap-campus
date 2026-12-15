<?php

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $author = null;

    #[ORM\ManyToOne(targetEntity: Offer::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offer $offer = null;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 5)]
    private int $rating = 5;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 1500)]
    private ?string $comment = null;

    #[ORM\Column]
    private bool $isReported = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reportReason = null;

    #[ORM\Column]
    private bool $isHidden = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getAuthor(): ?User { return $this->author; }
    public function setAuthor(User $author): static { $this->author = $author; return $this; }
    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(Offer $offer): static { $this->offer = $offer; return $this; }
    public function getRating(): int { return $this->rating; }
    public function setRating(int $rating): static { $this->rating = $rating; return $this; }
    public function getComment(): ?string { return $this->comment; }
    public function setComment(string $comment): static { $this->comment = trim($comment); return $this; }
    public function isReported(): bool { return $this->isReported; }
    public function setIsReported(bool $isReported): static { $this->isReported = $isReported; return $this; }
    public function getReportReason(): ?string { return $this->reportReason; }
    public function setReportReason(?string $reportReason): static { $this->reportReason = $reportReason; return $this; }
    public function isHidden(): bool { return $this->isHidden; }
    public function setIsHidden(bool $isHidden): static { $this->isHidden = $isHidden; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
