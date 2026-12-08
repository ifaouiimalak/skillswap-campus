<?php

namespace App\Service;

use App\Entity\Availability;
use App\Entity\Booking;
use App\Entity\Offer;
use App\Entity\Session;
use App\Entity\Transaction;
use App\Entity\User;
use App\Entity\Wallet;
use Doctrine\ORM\EntityManagerInterface;

class BookingWorkflowService
{
    private const ALLOWED_TRANSITIONS = [
        Booking::STATUS_BROUILLON => [Booking::STATUS_EN_ATTENTE, Booking::STATUS_ANNULE],
        Booking::STATUS_EN_ATTENTE => [Booking::STATUS_CONFIRME, Booking::STATUS_ANNULE],
        Booking::STATUS_CONFIRME => [Booking::STATUS_EN_COURS, Booking::STATUS_ANNULE, Booking::STATUS_REMBOURSE],
        Booking::STATUS_EN_COURS => [Booking::STATUS_TERMINE, Booking::STATUS_ANNULE],
        Booking::STATUS_TERMINE => [Booking::STATUS_REMBOURSE],
        Booking::STATUS_ANNULE => [Booking::STATUS_REMBOURSE],
        Booking::STATUS_REMBOURSE => [],
    ];

    public function __construct(private EntityManagerInterface $em) {}

    public function createAndConfirmBooking(
        User $student,
        Offer $offer,
        Availability $availability,
        string $paymentMethod
    ): Booking {
        // Contrôle serveur anti double-réservation
        if ($availability->isBooked()) {
            throw new \DomainException('Ce créneau vient déjà d\'être réservé par un autre utilisateur.');
        }

        $wallet = $student->getWallet();
        if (!$wallet) {
            $wallet = (new Wallet())->setOwner($student);
            $student->setWallet($wallet);
            $this->em->persist($wallet);
        }

        if ($paymentMethod === Booking::PAYMENT_CREDITS && $wallet->getTimeCredits() < $offer->getPriceCredits()) {
            throw new \DomainException('Solde de crédits-temps insuffisant pour cette réservation.');
        }

        $booking = new Booking();
        $booking->setStudent($student)
            ->setOffer($offer)
            ->setAvailability($availability)
            ->setPaymentMethod($paymentMethod)
            ->setTotalCredits($paymentMethod === Booking::PAYMENT_CREDITS ? $offer->getPriceCredits() : 0)
            ->setTotalEur($paymentMethod === Booking::PAYMENT_SIMULATED ? $offer->getPriceEur() : '0.00');

        // Verrouiller le créneau
        $availability->setIsBooked(true);

        // Débit portefeuille ou paiement simulé
        $tx = new Transaction();
        $tx->setWallet($wallet);
        if ($paymentMethod === Booking::PAYMENT_CREDITS) {
            $wallet->deductTimeCredits($offer->getPriceCredits());
            $tx->setType(Transaction::TYPE_CREDIT_SPENT)
                ->setAmountCredits(-$offer->getPriceCredits())
                ->setDescription('Réservation crédits-temps : ' . $offer->getTitle());
        } else {
            $tx->setType(Transaction::TYPE_PAYMENT_SIMULATED)
                ->setAmountEur($offer->getPriceEur())
                ->setDescription('Paiement simulé : ' . $offer->getTitle());
        }

        $this->em->persist($booking);
        $this->em->persist($tx);

        // Transitions validées & journalisées : Brouillon -> En attente -> Confirmé
        $this->transition($booking, Booking::STATUS_EN_ATTENTE, $student->getUserIdentifier());
        $this->transition($booking, Booking::STATUS_CONFIRME, 'system');

        $this->em->flush();
        return $booking;
    }

    public function transition(Booking $booking, string $targetStatus, string $actor): void
    {
        $current = $booking->getStatus();
        $allowed = self::ALLOWED_TRANSITIONS[$current] ?? [];
        if (!in_array($targetStatus, $allowed, true)) {
            throw new \DomainException(sprintf('Transition invalide : %s → %s.', $current, $targetStatus));
        }

        $booking->logTransition($current, $targetStatus, $actor);
        $booking->setStatus($targetStatus);

        // Génération automatique du QR / code de session à la confirmation
        if ($targetStatus === Booking::STATUS_CONFIRME && !$booking->getSession()) {
            $session = new Session();
            $session->setBooking($booking);
            $booking->setSession($session);
            $this->em->persist($session);
        }

        if ($targetStatus === Booking::STATUS_EN_COURS && $booking->getSession()) {
            $booking->getSession()->setStartedAt(new \DateTimeImmutable());
        }

        // Clôture de séance : créditer automatiquement le mentor (1h enseignée = 1h réservée)
        if ($targetStatus === Booking::STATUS_TERMINE && $booking->getSession() && !$booking->getSession()->isMentorCredited()) {
            $session = $booking->getSession();
            $session->setCompletedAt(new \DateTimeImmutable());
            $session->setMentorCredited(true);

            $mentor = $booking->getOffer()->getMentor();
            $mentorWallet = $mentor->getWallet();
            if (!$mentorWallet) {
                $mentorWallet = (new Wallet())->setOwner($mentor);
                $mentor->setWallet($mentorWallet);
                $this->em->persist($mentorWallet);
            }

            $earnedHours = max(1, $booking->getOffer()->getPriceCredits());
            $mentorWallet->addTimeCredits($earnedHours);

            $creditTx = (new Transaction())
                ->setWallet($mentorWallet)
                ->setType(Transaction::TYPE_CREDIT_EARNED)
                ->setAmountCredits($earnedHours)
                ->setDescription('Séance clôturée (mentorat) : ' . $booking->getOffer()->getTitle());
            $this->em->persist($creditTx);
        }

        // Annulation ou remboursement : libérer le créneau et rembourser les crédits si besoin
        if (in_array($targetStatus, [Booking::STATUS_ANNULE, Booking::STATUS_REMBOURSE], true)) {
            $booking->getAvailability()->setIsBooked(false);
            if ($targetStatus === Booking::STATUS_REMBOURSE && $booking->getTotalCredits() > 0 && $booking->getStudent()->getWallet()) {
                $studentWallet = $booking->getStudent()->getWallet();
                $studentWallet->addTimeCredits($booking->getTotalCredits());
                $refundTx = (new Transaction())
                    ->setWallet($studentWallet)
                    ->setType(Transaction::TYPE_REFUND)
                    ->setAmountCredits($booking->getTotalCredits())
                    ->setDescription('Remboursement réservation #' . $booking->getId());
                $this->em->persist($refundTx);
            }
        }
    }
}
