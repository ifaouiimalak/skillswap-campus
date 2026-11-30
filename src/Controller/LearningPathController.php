<?php

namespace App\Controller;

use App\Entity\LearningPath;
use App\Form\LearningPathType;
use App\Repository\LearningPathRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/learning-paths')]
class LearningPathController extends AbstractController
{
    #[Route('', name: 'app_learning_path_index')]
    public function index(LearningPathRepository $repository): Response
    {
        return $this->render('learning_path/index.html.twig', ['paths' => $repository->findAll()]);
    }

    #[Route('/new', name: 'app_learning_path_new')]
    #[IsGranted('ROLE_STAFF')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $path = new LearningPath();
        $form = $this->createForm(LearningPathType::class, $path);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($path);
            $em->flush();
            $this->addFlash('success', 'Parcours créé.');
            return $this->redirectToRoute('app_learning_path_index');
        }
        return $this->render('learning_path/form.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_learning_path_show')]
    public function show(LearningPath $path): Response
    {
        return $this->render('learning_path/show.html.twig', ['path' => $path]);
    }
}
