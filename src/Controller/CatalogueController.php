<?php

namespace App\Controller;

use App\Entity\Offer;
use App\Entity\User;
use App\Repository\OfferRepository;
use App\Repository\SkillRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'app_catalogue')]
    public function index(
        Request $request,
        OfferRepository $offerRepository,
        SkillRepository $skillRepository,
        PaginatorInterface $paginator
    ): Response {
        $filters = [
            'q' => $request->query->get('q'),
            'skill' => $request->query->get('skill'),
            'level' => $request->query->get('level'),
            'language' => $request->query->get('language'),
            'minRating' => $request->query->get('minRating'),
            'availableOnly' => $request->query->getBoolean('availableOnly'),
        ];

        $query = $offerRepository->buildSearchQuery($filters);
        $pagination = $paginator->paginate($query, $request->query->getInt('page', 1), 6);

        return $this->render('catalogue/index.html.twig', [
            'pagination' => $pagination,
            'skills' => $skillRepository->findAll(),
            'filters' => $filters,
        ]);
    }

    #[Route('/catalogue/offer/{id}', name: 'app_catalogue_show')]
    public function show(Offer $offer): Response
    {
        return $this->render('catalogue/show.html.twig', [
            'offer' => $offer,
            'freeSlots' => $offer->getFreeAvailabilities(),
        ]);
    }

    #[Route('/catalogue/offer/{id}/favorite', name: 'app_catalogue_toggle_favorite', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggleFavorite(Offer $offer, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('fav_' . $offer->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();
        if ($user->getFavoriteOffers()->contains($offer)) {
            $user->removeFavoriteOffer($offer);
            $this->addFlash('info', 'Offre retirée des favoris.');
        } else {
            $user->addFavoriteOffer($offer);
            $this->addFlash('success', 'Offre ajoutée à vos favoris.');
        }
        $em->flush();

        return $this->redirectToRoute('app_catalogue_show', ['id' => $offer->getId()]);
    }

    #[Route('/catalogue/favorites', name: 'app_catalogue_favorites')]
    #[IsGranted('ROLE_USER')]
    public function favorites(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('catalogue/favorites.html.twig', [
            'favorites' => $user->getFavoriteOffers(),
        ]);
    }
}
