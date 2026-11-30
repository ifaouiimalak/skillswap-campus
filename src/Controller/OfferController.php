<?php

namespace App\Controller;

use App\Entity\Offer;
use App\Entity\User;
use App\Form\OfferType;
use App\Repository\OfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offers')]
#[IsGranted('ROLE_USER')]
class OfferController extends AbstractController
{
    #[Route('', name: 'app_offer_index')]
    public function index(OfferRepository $offerRepository): Response
    {
        $offers = $this->isGranted('ROLE_ADMIN')
            ? $offerRepository->findBy([], ['createdAt' => 'DESC'])
            : $offerRepository->findBy(['mentor' => $this->getUser()], ['createdAt' => 'DESC']);

        return $this->render('offer/index.html.twig', ['offers' => $offers]);
    }

    #[Route('/new', name: 'app_offer_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $offer->setMentor($user);
            $offer->setStatus($this->isGranted('ROLE_ADMIN') ? Offer::STATUS_APPROVED : Offer::STATUS_PENDING);
            $em->persist($offer);
            $em->flush();

            $this->addFlash('success', 'Offre créée (en attente de validation admin).');
            return $this->redirectToRoute('app_offer_index');
        }

        return $this->render('offer/form.html.twig', ['form' => $form, 'title' => 'Nouvelle offre']);
    }

    #[Route('/{id}/edit', name: 'app_offer_edit')]
    public function edit(Offer $offer, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && $offer->getMentor() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Offre mise à jour.');
            return $this->redirectToRoute('app_offer_index');
        }

        return $this->render('offer/form.html.twig', ['form' => $form, 'title' => 'Modifier l\'offre']);
    }

    #[Route('/{id}/delete', name: 'app_offer_delete', methods: ['POST'])]
    public function delete(Offer $offer, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && $offer->getMentor() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        if ($this->isCsrfTokenValid('delete_offer_' . $offer->getId(), (string) $request->request->get('_token'))) {
            $em->remove($offer);
            $em->flush();
            $this->addFlash('info', 'Offre supprimée.');
        }

        return $this->redirectToRoute('app_offer_index');
    }
}
