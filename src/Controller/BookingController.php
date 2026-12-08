<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Repository\BookingRepository;
use App\Security\UserVoter;
use App\Service\BookingWorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/bookings')]
#[IsGranted('ROLE_USER')]
class BookingController extends AbstractController
{
    #[Route('', name: 'app_booking_index')]
    public function index(BookingRepository $bookingRepository): Response
    {
        return $this->render('booking/index.html.twig', [
            'bookings' => $bookingRepository->findBy(['student' => $this->getUser()], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_booking_show')]
    public function show(Booking $booking): Response
    {
        $this->denyAccessUnlessGranted(UserVoter::BOOKING_ACCESS, $booking);

        return $this->render('booking/show.html.twig', ['booking' => $booking]);
    }

    #[Route('/{id}/transition/{target}', name: 'app_booking_transition', methods: ['POST'])]
    public function transition(
        Booking $booking,
        string $target,
        Request $request,
        BookingWorkflowService $workflow,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted(UserVoter::BOOKING_ACCESS, $booking);
        if (!$this->isCsrfTokenValid('booking_tx_' . $booking->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $workflow->transition($booking, $target, $this->getUser()->getUserIdentifier());
            $em->flush();
            $this->addFlash('success', sprintf('Statut mis à jour : %s.', $target));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_booking_show', ['id' => $booking->getId()]);
    }
}
