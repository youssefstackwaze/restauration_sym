<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'placeholder' => 'Choisir un client',
            ])
            ->add('date', null, ['label' => 'Date et heure'])
            ->add('nombrePersonnes', null, ['label' => 'Nombre de personnes'])
            ->add('commentaire')
            ->add('statut', EnumType::class, [
                'class' => StatutReservation::class,
                'choice_label' => 'libelle',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
