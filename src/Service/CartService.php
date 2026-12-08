<?php

namespace App\Service;

use App\Repository\AvailabilityRepository;
use App\Repository\OfferRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private const SESSION_KEY = 'skillswap_cart';

    public function __construct(
        private RequestStack $requestStack,
        private OfferRepository $offerRepository,
        private AvailabilityRepository $availabilityRepository
    ) {}

    public function add(int $offerId, int $availabilityId): void
    {
        $session = $this->requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);
        $key = $offerId . '_' . $availabilityId;
        $cart[$key] = ['offerId' => $offerId, 'availabilityId' => $availabilityId];
        $session->set(self::SESSION_KEY, $cart);
    }

    public function remove(string $key): void
    {
        $session = $this->requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);
        unset($cart[$key]);
        $session->set(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    public function getDetailedItems(): array
    {
        $cart = $this->requestStack->getSession()->get(self::SESSION_KEY, []);
        $items = [];
        foreach ($cart as $key => $entry) {
            $offer = $this->offerRepository->find($entry['offerId']);
            $slot = $this->availabilityRepository->find($entry['availabilityId']);
            if ($offer && $slot) {
                $items[$key] = ['offer' => $offer, 'availability' => $slot];
            }
        }
        return $items;
    }

    public function getTotals(): array
    {
        $credits = 0;
        $eur = 0.0;
        foreach ($this->getDetailedItems() as $item) {
            $credits += $item['offer']->getPriceCredits();
            $eur += (float) $item['offer']->getPriceEur();
        }
        return ['credits' => $credits, 'eur' => $eur];
    }
}
