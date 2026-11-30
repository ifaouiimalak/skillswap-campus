<?php

namespace App\Form;

use App\Entity\Availability;
use App\Entity\Offer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AvailabilityType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('offer', EntityType::class, ['class' => Offer::class, 'choice_label' => 'title', 'label' => 'Offre'])
            ->add('startAt', DateTimeType::class, ['label' => 'Début du créneau', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('endAt', DateTimeType::class, ['label' => 'Fin du créneau', 'widget' => 'single_text', 'input' => 'datetime_immutable']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Availability::class]);
    }
}
