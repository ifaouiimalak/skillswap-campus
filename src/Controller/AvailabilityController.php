<?php

namespace App\Controller;

use App\Entity\Availability;
use App\Form\AvailabilityType;
use App\Repository\AvailabilityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/availabilities')]
#[IsGranted('ROLE_USER')]
class AvailabilityController extends AbstractController
{
    #[Route('', name: 'app_availability_index')]
    public function index(AvailabilityRepository $repository): Response
    {
        return $this->render('availability/index.html.twig', [
            'availabilities' => $repository->findBy([], ['startAt' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_availability_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $availability = new Availability();
        $form = $this->createForm(AvailabilityType::class, $availability);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($availability);
            $em->flush();
            $this->addFlash('success', 'Créneau ajouté.');
            return $this->redirectToRoute('app_availability_index');
        }
        return $this->render('availability/form.html.twig', ['form' => $form]);
    }
}
