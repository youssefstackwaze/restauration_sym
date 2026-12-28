<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Plat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class PlatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'empty_data' => '',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 150)],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'label' => 'Catégorie',
                'choice_label' => 'nom',
                'placeholder' => 'Choisir une catégorie',
                'constraints' => [new Assert\NotNull()],
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (€)',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
                // Un champ vide est signalé par NotBlank, sans appeler setPrix(null).
                'setter' => static function (Plat $plat, ?string $prix): void {
                    if (null !== $prix) {
                        $plat->setPrix($prix);
                    }
                },
                'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 0, max: 99999999)],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description (facultatif)',
                'required' => false,
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo (facultatif)',
                'mapped' => false,
                'required' => false,
                'help' => 'JPEG, PNG ou WebP, 8 Mo maximum.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [new Assert\Image(
                    maxSize: '8M',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                    mimeTypesMessage: 'Choisissez une image JPEG, PNG ou WebP.',
                )],
            ])
            ->add('disponible', CheckboxType::class, [
                'label' => 'Disponible à la commande',
                'required' => false,
            ]);

        if ($builder->getData()?->getImage()) {
            $builder->add('supprimerPhoto', CheckboxType::class, [
                'label' => 'Supprimer la photo actuelle',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Plat::class]);
    }
}
