<?php

namespace App\Controller;

use App\Entity\Badge;
use App\Form\BadgeType;
use App\Repository\BadgeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BadgeController extends AbstractController
{
    #[Route('/admin/badges', name: 'app_admin_badge_index')]
    #[IsGranted('ROLE_ADMIN')]
    public function index(BadgeRepository $repository): Response
    {
        return $this->render('badge/index.html.twig', ['badges' => $repository->findAll()]);
    }

    #[Route('/admin/badges/new', name: 'app_admin_badge_new')]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $badge = new Badge();
        $form = $this->createForm(BadgeType::class, $badge);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($badge);
            $em->flush();
            $this->addFlash('success', 'Badge créé.');
            return $this->redirectToRoute('app_admin_badge_index');
        }
        return $this->render('badge/form.html.twig', ['form' => $form]);
    }

    #[Route('/account/certificate/{id}', name: 'app_badge_certificate')]
    #[IsGranted('ROLE_USER')]
    public function certificate(Badge $badge): Response
    {
        return $this->render('badge/certificate.html.twig', [
            'badge' => $badge,
            'user' => $this->getUser(),
        ]);
    }
}
