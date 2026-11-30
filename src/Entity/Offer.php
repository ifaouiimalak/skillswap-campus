<?php

namespace App\Entity;

use App\Repository\OfferRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: OfferRepository::class)]
#[Vich\Uploadable]
class Offer
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 160)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $mentor = null;

    #[ORM\ManyToOne(targetEntity: Skill::class, inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Skill $skill = null;

    #[ORM\Column(length: 40)]
    private string $level = 'debutant';

    #[ORM\Column(length: 40)]
    private string $language = 'Français';

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $priceCredits = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    #[Assert\PositiveOrZero]
    private string $priceEur = '15.00';

    #[ORM\Column]
    #[Assert\Positive]
    private int $durationMinutes = 60;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageFilename = null;

    #[Vich\UploadableField(mapping: 'offer_images', fileNameProperty: 'imageFilename')]
    #[Assert\File(
        maxSize: '3M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'Image JPEG, PNG ou WebP uniquement (max 3 Mo).'
    )]
    private ?File $imageFile = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::FLOAT)]
    private float $averageRating = 0.0;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, Availability> */
    #[ORM\OneToMany(targetEntity: Availability::class, mappedBy: 'offer', orphanRemoval: true, cascade: ['persist'])]
    private Collection $availabilities;

    /** @var Collection<int, LearningPath> */
    #[ORM\ManyToMany(targetEntity: LearningPath::class, mappedBy: 'offers')]
    private Collection $learningPaths;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'favoriteOffers')]
    private Collection $favoritedBy;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'offer', orphanRemoval: true)]
    private Collection $reviews;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->availabilities = new ArrayCollection();
        $this->learningPaths = new ArrayCollection();
        $this->favoritedBy = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = trim($title); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getMentor(): ?User { return $this->mentor; }
    public function setMentor(User $mentor): static { $this->mentor = $mentor; return $this; }
    public function getSkill(): ?Skill { return $this->skill; }
    public function setSkill(Skill $skill): static { $this->skill = $skill; return $this; }
    public function getLevel(): string { return $this->level; }
    public function setLevel(string $level): static { $this->level = $level; return $this; }
    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $language): static { $this->language = $language; return $this; }
    public function getPriceCredits(): int { return $this->priceCredits; }
    public function setPriceCredits(int $priceCredits): static { $this->priceCredits = $priceCredits; return $this; }
    public function getPriceEur(): string { return $this->priceEur; }
    public function setPriceEur(string $priceEur): static { $this->priceEur = $priceEur; return $this; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $durationMinutes): static { $this->durationMinutes = $durationMinutes; return $this; }
    public function getImageFilename(): ?string { return $this->imageFilename; }
    public function setImageFilename(?string $imageFilename): static { $this->imageFilename = $imageFilename; return $this; }
    public function getImageFile(): ?File { return $this->imageFile; }
    public function setImageFile(?File $imageFile = null): static
    {
        $this->imageFile = $imageFile;
        if (null !== $imageFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getAverageRating(): float { return $this->averageRating; }
    public function setAverageRating(float $averageRating): static { $this->averageRating = $averageRating; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, Availability> */
    public function getAvailabilities(): Collection { return $this->availabilities; }
    /** @return Collection<int, LearningPath> */
    public function getLearningPaths(): Collection { return $this->learningPaths; }
    /** @return Collection<int, User> */
    public function getFavoritedBy(): Collection { return $this->favoritedBy; }
    /** @return Collection<int, Review> */
    public function getReviews(): Collection { return $this->reviews; }

    public function getFreeAvailabilities(): array
    {
        return $this->availabilities->filter(fn(Availability $a) => !$a->isBooked())->toArray();
    }

    public function __toString(): string { return (string) $this->title; }
}
