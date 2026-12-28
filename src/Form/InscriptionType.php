<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class InscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('coordonnees', CoordonneesType::class, ['inherit_data' => true, 'label' => false])
            ->add('email', EmailType::class, [
                'empty_data' => '',
                'attr' => ['autocomplete' => 'email'],
                'constraints' => [new Assert\Email(), new Assert\Length(max: 180)],
            ])
            ->add('plainPassword', NouveauMotDePasseType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'validation_groups' => ['Default', 'user:create'],
        ]);
    }
}
