<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Offer;
use App\Entity\User;
use App\Repository\AvailabilityRepository;
use App\Repository\BookingRepository;
use App\Repository\OfferRepository;
use App\Repository\ReviewRepository;
use App\Repository\SkillRepository;
use App\Repository\UserRepository;
use App\Service\BookingWorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard')]
    public function dashboard(
        Request $request,
        BookingRepository $bookingRepo,
        AvailabilityRepository $availRepo,
        OfferRepository $offerRepo,
        UserRepository $userRepo,
        SkillRepository $skillRepo
    ): Response {
        $days = $request->query->getInt('days', 30);
        $since = new \DateTimeImmutable(sprintf('-%d days', max(1, $days)));

        $bookings = $bookingRepo->findAll();
        $recentBookings = array_filter($bookings, fn(Booking $b) => $b->getCreatedAt() >= $since);

        // KPI 1 : Chiffre d'affaires simulé
        $revenueEur = array_reduce($recentBookings, fn(float $carry, Booking $b) => $carry + (float) $b->getTotalEur(), 0.0);

        // KPI 2 : Taux de remplissage des créneaux
        $totalSlots = count($availRepo->findAll());
        $bookedSlots = count($availRepo->findBy(['isBooked' => true]));
        $fillRate = $totalSlots > 0 ? round(($bookedSlots / $totalSlots) * 100, 1) : 0.0;

        // KPI 3 : Rétention (utilisateurs avec >= 2 réservations)
        $users = $userRepo->findAll();
        $returning = count(array_filter($users, fn(User $u) => $u->getBookings()->count() >= 2));
        $retentionRate = count($users) > 0 ? round(($returning / count($users)) * 100, 1) : 0.0;

        // KPI 4 : Compétences populaires (données Chart.js)
        $skillLabels = [];
        $skillCounts = [];
        foreach ($skillRepo->findAll() as $skill) {
            $skillLabels[] = $skill->getName();
            $skillCounts[] = $skill->getOffers()->count();
        }

        // Répartition statuts réservations (Chart.js #2)
        $statusCounts = [
            'confirme' => 0,
            'en_cours' => 0,
            'termine' => 0,
            'annule' => 0,
            'rembourse' => 0,
        ];
        foreach ($recentBookings as $b) {
            if (isset($statusCounts[$b->getStatus()])) {
                $statusCounts[$b->getStatus()]++;
            }
        }

        return $this->render('admin/dashboard.html.twig', [
            'days' => $days,
            'revenueEur' => $revenueEur,
            'fillRate' => $fillRate,
            'retentionRate' => $retentionRate,
            'totalBookings' => count($recentBookings),
            'pendingOffersCount' => count($offerRepo->findBy(['status' => Offer::STATUS_PENDING])),
            'skillLabels' => $skillLabels,
            'skillCounts' => $skillCounts,
            'statusLabels' => array_keys($statusCounts),
            'statusValues' => array_values($statusCounts),
        ]);
    }

    #[Route('/export-csv', name: 'app_admin_export_csv')]
    public function exportCsv(BookingRepository $bookingRepo): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($bookingRepo) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Etudiant', 'Offre', 'Statut', 'Credits', 'Montant (TND)', 'Date'], ';');
            foreach ($bookingRepo->findAll() as $b) {
                fputcsv($handle, [
                    $b->getId(),
                    $b->getStudent()->getEmail(),
                    $b->getOffer()->getTitle(),
                    $b->getStatus(),
                    $b->getTotalCredits(),
                    $b->getTotalEur(),
                    $b->getCreatedAt()->format('Y-m-d H:i'),
                ], ';');
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="skillswap_stats.csv"');
        return $response;
    }

    #[Route('/moderation', name: 'app_admin_moderation')]
    public function moderation(
        OfferRepository $offerRepo,
        UserRepository $userRepo,
        ReviewRepository $reviewRepo,
        BookingRepository $bookingRepo
    ): Response {
        return $this->render('admin/moderation.html.twig', [
            'pendingOffers' => $offerRepo->findBy(['status' => Offer::STATUS_PENDING]),
            'users' => $userRepo->findAllOrderedByDate(),
            'reportedReviews' => $reviewRepo->findBy(['isReported' => true]),
            'bookings' => $bookingRepo->findBy([], ['createdAt' => 'DESC'], 20),
        ]);
    }

    #[Route('/offer/{id}/status/{status}', name: 'app_admin_offer_status', methods: ['POST'])]
    public function setOfferStatus(Offer $offer, string $status, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('mod_offer_' . $offer->getId(), (string) $request->request->get('_token'))
            && in_array($status, [Offer::STATUS_APPROVED, Offer::STATUS_REJECTED], true)) {
            $offer->setStatus($status);
            $em->flush();
            $this->addFlash('success', sprintf('Offre #%d passée à : %s.', $offer->getId(), $status));
        }
        return $this->redirectToRoute('app_admin_moderation');
    }

    #[Route('/user/{id}/toggle-block', name: 'app_admin_user_block', methods: ['POST'])]
    public function toggleBlockUser(User $user, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('block_user_' . $user->getId(), (string) $request->request->get('_token'))) {
            $user->setIsBlocked(!$user->isBlocked());
            $em->flush();
            $this->addFlash('info', sprintf('Compte %s %s.', $user->getEmail(), $user->isBlocked() ? 'bloqué' : 'débloqué'));
        }
        return $this->redirectToRoute('app_admin_moderation');
    }

    #[Route('/booking/{id}/refund', name: 'app_admin_booking_refund', methods: ['POST'])]
    public function refundBooking(Booking $booking, Request $request, BookingWorkflowService $workflow, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('refund_booking_' . $booking->getId(), (string) $request->request->get('_token'))) {
            try {
                $workflow->transition($booking, Booking::STATUS_REMBOURSE, $this->getUser()->getUserIdentifier());
                $em->flush();
                $this->addFlash('success', 'Réservation remboursée.');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }
        return $this->redirectToRoute('app_admin_moderation');
    }
}
