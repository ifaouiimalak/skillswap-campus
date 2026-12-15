<?php

namespace App\Entity;

use App\Repository\BadgeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BadgeRepository::class)]
class Badge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $name = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    private ?string $code = null;

    #[ORM\Column(length: 255)]
    private string $description = '';

    #[ORM\Column(length: 20)]
    private string $icon = '★';

    #[ORM\Column(length: 50)]
    private string $criteriaType = 'sessions_completed';

    #[ORM\Column]
    private int $threshold = 1;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'badges')]
    #[ORM\JoinTable(name: 'user_badges')]
    private Collection $users;

    public function __construct()
    {
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getCode(): ?string { return $this->code; }
    public function setCode(string $code): static { $this->code = strtoupper($code); return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getIcon(): string { return $this->icon; }
    public function setIcon(string $icon): static { $this->icon = $icon; return $this; }
    public function getCriteriaType(): string { return $this->criteriaType; }
    public function setCriteriaType(string $criteriaType): static { $this->criteriaType = $criteriaType; return $this; }
    public function getThreshold(): int { return $this->threshold; }
    public function setThreshold(int $threshold): static { $this->threshold = $threshold; return $this; }
    /** @return Collection<int, User> */
    public function getUsers(): Collection { return $this->users; }
    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
        }
        return $this;
    }
}
