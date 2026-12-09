<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
class Booking
{
    public const STATUS_BROUILLON = 'brouillon';
    public const STATUS_EN_ATTENTE = 'en_attente';
    public const STATUS_CONFIRME = 'confirme';
    public const STATUS_EN_COURS = 'en_cours';
    public const STATUS_TERMINE = 'termine';
    public const STATUS_ANNULE = 'annule';
    public const STATUS_REMBOURSE = 'rembourse';

    public const PAYMENT_CREDITS = 'credits';
    public const PAYMENT_SIMULATED = 'simulated_card';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $student = null;

    #[ORM\ManyToOne(targetEntity: Offer::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Offer $offer = null;

    #[ORM\ManyToOne(targetEntity: Availability::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Availability $availability = null;

    #[ORM\Column(length: 30)]
    private string $paymentMethod = self::PAYMENT_CREDITS;

    #[ORM\Column]
    private int $totalCredits = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $totalEur = '0.00';

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_BROUILLON;

    /** @var list<array{from: string, to: string, at: string, actor: string}> */
    #[ORM\Column(type: Types::JSON)]
    private array $statusHistory = [];

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToOne(mappedBy: 'booking', targetEntity: Session::class, cascade: ['persist', 'remove'])]
    private ?Session $session = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int { return $this->id; }
    public function getStudent(): ?User { return $this->student; }
    public function setStudent(User $student): static { $this->student = $student; return $this; }
    public function getOffer(): ?Offer { return $this->offer; }
    public function setOffer(Offer $offer): static { $this->offer = $offer; return $this; }
    public function getAvailability(): ?Availability { return $this->availability; }
    public function setAvailability(Availability $availability): static { $this->availability = $availability; return $this; }
    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $paymentMethod): static { $this->paymentMethod = $paymentMethod; return $this; }
    public function getTotalCredits(): int { return $this->totalCredits; }
    public function setTotalCredits(int $totalCredits): static { $this->totalCredits = $totalCredits; return $this; }
    public function getTotalEur(): string { return $this->totalEur; }
    public function setTotalEur(string $totalEur): static { $this->totalEur = $totalEur; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; $this->updatedAt = new \DateTimeImmutable(); return $this; }
    public function getStatusHistory(): array { return $this->statusHistory; }
    public function logTransition(string $from, string $to, string $actor): static
    {
        $this->statusHistory[] = [
            'from' => $from,
            'to' => $to,
            'at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'actor' => $actor,
        ];
        return $this;
    }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getSession(): ?Session { return $this->session; }
    public function setSession(?Session $session): static
    {
        if ($session !== null && $session->getBooking() !== $this) {
            $session->setBooking($this);
        }
        $this->session = $session;
        return $this;
    }
}
