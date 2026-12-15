<?php

namespace App\Controller;

use App\Entity\Offer;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reviews')]
#[IsGranted('ROLE_USER')]
class ReviewController extends AbstractController
{
    #[Route('/offer/{offerId}/new', name: 'app_review_new')]
    public function new(int $offerId, Request $request, EntityManagerInterface $em): Response
    {
        $offer = $em->getRepository(Offer::class)->find($offerId);
        if (!$offer) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $review->setAuthor($user)->setOffer($offer);
            $em->persist($review);
            $em->flush();

            // Recalcul de la moyenne
            $reviews = $offer->getReviews();
            if ($reviews->count() > 0) {
                $sum = array_sum($reviews->map(fn(Review $r) => $r->getRating())->toArray());
                $offer->setAverageRating(round($sum / $reviews->count(), 2));
                $em->flush();
            }

            $this->addFlash('success', 'Merci ! Votre avis a été publié.');
            return $this->redirectToRoute('app_catalogue_show', ['id' => $offer->getId()]);
        }

        return $this->render('review/form.html.twig', ['form' => $form, 'offer' => $offer]);
    }

    #[Route('/{id}/report', name: 'app_review_report', methods: ['POST'])]
    public function report(Review $review, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('report_review_' . $review->getId(), (string) $request->request->get('_token'))) {
            $review->setIsReported(true)->setReportReason((string) $request->request->get('reason', 'Contenu inapproprié'));
            $em->flush();
            $this->addFlash('warning', 'Avis signalé à l\'équipe de modération.');
        }
        return $this->redirectToRoute('app_catalogue_show', ['id' => $review->getOffer()->getId()]);
    }
}
