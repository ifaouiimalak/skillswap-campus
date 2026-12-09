<?php

namespace App\Entity;

use App\Repository\WalletRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WalletRepository::class)]
class Wallet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'wallet', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    #[ORM\Column]
    private int $timeCredits = 2;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $balanceEur = '50.00';

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, Transaction> */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'wallet', orphanRemoval: true)]
    private Collection $transactions;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
        $this->transactions = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(User $owner): static { $this->owner = $owner; return $this; }
    public function getTimeCredits(): int { return $this->timeCredits; }
    public function setTimeCredits(int $timeCredits): static { $this->timeCredits = $timeCredits; $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function addTimeCredits(int $hours): static { $this->timeCredits += $hours; $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function deductTimeCredits(int $hours): static { $this->timeCredits = max(0, $this->timeCredits - $hours); $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function getBalanceEur(): string { return $this->balanceEur; }
    public function setBalanceEur(string $balanceEur): static { $this->balanceEur = $balanceEur; $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    /** @return Collection<int, Transaction> */
    public function getTransactions(): Collection { return $this->transactions; }
}
