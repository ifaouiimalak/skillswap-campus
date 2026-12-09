<?php

namespace App\Form;

use App\Entity\LearningPath;
use App\Entity\Offer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LearningPathType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre du parcours'])
            ->add('description', TextareaType::class, ['label' => 'Objectif pédagogique', 'attr' => ['rows' => 3]])
            ->add('targetLevel', ChoiceType::class, [
                'label' => 'Niveau visé',
                'choices' => ['Débutant' => 'debutant', 'Intermédiaire' => 'intermediaire', 'Avancé' => 'avance'],
            ])
            ->add('estimatedHours', IntegerType::class, ['label' => 'Durée estimée (heures)'])
            ->add('offers', EntityType::class, [
                'class' => Offer::class,
                'choice_label' => 'title',
                'multiple' => true,
                'expanded' => true,
                'label' => 'Offres associées',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LearningPath::class]);
    }
}
