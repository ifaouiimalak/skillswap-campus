<?php

namespace App\Form;

use App\Entity\Badge;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BadgeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom du badge'])
            ->add('code', TextType::class, ['label' => 'Code unique'])
            ->add('icon', TextType::class, ['label' => 'Icône'])
            ->add('description', TextType::class, ['label' => 'Description'])
            ->add('criteriaType', ChoiceType::class, [
                'label' => 'Critère',
                'choices' => [
                    'Sessions terminées' => 'sessions_completed',
                    'Heures de mentorat' => 'mentor_hours',
                    'Série (Streak)' => 'streak',
                ],
            ])
            ->add('threshold', IntegerType::class, ['label' => 'Seuil']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Badge::class]);
    }
}
