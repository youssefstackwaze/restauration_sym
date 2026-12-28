<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Un nouveau mot de passe et sa confirmation.
 */
class NouveauMotDePasseType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'type' => PasswordType::class,
            'invalid_message' => 'Les deux mots de passe sont différents.',
            'options' => ['attr' => ['autocomplete' => 'new-password']],
            'first_options' => ['label' => 'Mot de passe', 'help' => '8 caractères minimum.'],
            'second_options' => ['label' => 'Confirmer le mot de passe'],
        ]);
    }

    public function getParent(): string
    {
        return RepeatedType::class;
    }
}
