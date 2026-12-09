<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\User;
use App\Service\BookingWorkflowService;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cart')]
#[IsGranted('ROLE_USER')]
class CartController extends AbstractController
{
    #[Route('', name: 'app_cart_index')]
    public function index(CartService $cartService): Response
    {
        return $this->render('cart/index.html.twig', [
            'items' => $cartService->getDetailedItems(),
            'totals' => $cartService->getTotals(),
        ]);
    }

    #[Route('/add/{offerId}/{availabilityId}', name: 'app_cart_add', methods: ['POST'])]
    public function add(int $offerId, int $availabilityId, Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_add_' . $availabilityId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $cartService->add($offerId, $availabilityId);
        $this->addFlash('success', 'Atelier ajouté au panier.');
        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/remove/{key}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(string $key, Request $request, CartService $cartService): Response
    {
        if ($this->isCsrfTokenValid('cart_remove_' . $key, (string) $request->request->get('_token'))) {
            $cartService->remove($key);
            $this->addFlash('info', 'Atelier retiré du panier.');
        }
        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/checkout', name: 'app_cart_checkout', methods: ['POST'])]
    public function checkout(
        Request $request,
        CartService $cartService,
        BookingWorkflowService $workflow
    ): Response {
        if (!$this->isCsrfTokenValid('cart_checkout', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $paymentMethod = $request->request->get('payment_method', Booking::PAYMENT_CREDITS);
        /** @var User $user */
        $user = $this->getUser();
        $items = $cartService->getDetailedItems();

        if (empty($items)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart_index');
        }

        try {
            foreach ($items as $item) {
                $workflow->createAndConfirmBooking($user, $item['offer'], $item['availability'], $paymentMethod);
            }
            $cartService->clear();
            $this->addFlash('success', 'Réservation(s) confirmée(s) ! Vos codes/QR de session ont été générés.');
            return $this->redirectToRoute('app_booking_index');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('app_cart_index');
        }
    }
}
