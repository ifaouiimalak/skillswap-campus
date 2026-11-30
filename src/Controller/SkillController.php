<?php

namespace App\Controller;

use App\Entity\Skill;
use App\Form\SkillType;
use App\Repository\SkillRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/skills')]
#[IsGranted('ROLE_STAFF')]
class SkillController extends AbstractController
{
    #[Route('', name: 'app_skill_index')]
    public function index(SkillRepository $skillRepository): Response
    {
        return $this->render('skill/index.html.twig', ['skills' => $skillRepository->findAll()]);
    }

    #[Route('/new', name: 'app_skill_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $skill = new Skill();
        $form = $this->createForm(SkillType::class, $skill);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($skill);
            $em->flush();
            $this->addFlash('success', 'Compétence ajoutée.');
            return $this->redirectToRoute('app_skill_index');
        }
        return $this->render('skill/form.html.twig', ['form' => $form, 'title' => 'Nouvelle compétence']);
    }

    #[Route('/{id}/edit', name: 'app_skill_edit')]
    public function edit(Skill $skill, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SkillType::class, $skill);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Compétence modifiée.');
            return $this->redirectToRoute('app_skill_index');
        }
        return $this->render('skill/form.html.twig', ['form' => $form, 'title' => 'Modifier la compétence']);
    }
}
