<?php

namespace App\Form;

use App\Entity\Offer;
use App\Entity\Skill;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre de l\'offre'])
            ->add('skill', EntityType::class, ['class' => Skill::class, 'choice_label' => 'name', 'label' => 'Compétence'])
            ->add('level', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => ['Débutant' => 'debutant', 'Intermédiaire' => 'intermediaire', 'Avancé' => 'avance'],
            ])
            ->add('language', ChoiceType::class, [
                'label' => 'Langue',
                'choices' => ['Français' => 'Français', 'Anglais' => 'Anglais', 'Arabe' => 'Arabe'],
            ])
            ->add('priceCredits', IntegerType::class, ['label' => 'Tarif en crédits-temps (heures)'])
            ->add('priceEur', MoneyType::class, ['label' => 'Tarif paiement simulé', 'currency' => 'TND'])
            ->add('durationMinutes', IntegerType::class, ['label' => 'Durée (minutes)'])
            ->add('description', TextareaType::class, ['label' => 'Description détaillée', 'attr' => ['rows' => 4]])
            ->add('imageFile', FileType::class, ['label' => 'Image de couverture (JPEG/PNG/WebP)', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Offer::class]);
    }
}
