<?php

namespace App\Entity;

use App\Repository\TransactionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TransactionRepository::class)]
class Transaction
{
    public const TYPE_CREDIT_EARNED = 'credit_earned';
    public const TYPE_CREDIT_SPENT = 'credit_spent';
    public const TYPE_PAYMENT_SIMULATED = 'payment_simulated';
    public const TYPE_REFUND = 'refund';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Wallet::class, inversedBy: 'transactions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Wallet $wallet = null;

    #[ORM\Column(length: 40)]
    private string $type = self::TYPE_CREDIT_SPENT;

    #[ORM\Column]
    private int $amountCredits = 0;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $amountEur = '0.00';

    #[ORM\Column(length: 60, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 255)]
    private string $description = '';

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = 'TX-' . strtoupper(bin2hex(random_bytes(5)));
    }

    public function getId(): ?int { return $this->id; }
    public function getWallet(): ?Wallet { return $this->wallet; }
    public function setWallet(Wallet $wallet): static { $this->wallet = $wallet; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }
    public function getAmountCredits(): int { return $this->amountCredits; }
    public function setAmountCredits(int $amountCredits): static { $this->amountCredits = $amountCredits; return $this; }
    public function getAmountEur(): string { return $this->amountEur; }
    public function setAmountEur(string $amountEur): static { $this->amountEur = $amountEur; return $this; }
    public function getReference(): ?string { return $this->reference; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
