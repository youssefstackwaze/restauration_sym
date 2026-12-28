<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Repository\CategorieRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class RechercheMenuType extends AbstractType
{
    public function __construct(private CategorieRepository $categorieRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', SearchType::class, [
                'label' => 'Nom du plat',
                'required' => false,
                'constraints' => [new Assert\Length(max: 150)],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'label' => 'Catégorie',
                'choices' => $this->categorieRepository->findBy([], ['nom' => 'ASC']),
                'choice_label' => 'nom',
                'placeholder' => 'Toutes',
                'required' => false,
            ])
            ->add('prixMax', NumberType::class, [
                'label' => 'Prix maximum (€)',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'required' => false,
                'attr' => ['min' => 0, 'step' => '0.01'],
                'constraints' => [new Assert\PositiveOrZero()],
            ])
            ->add('disponible', CheckboxType::class, [
                'label' => 'Disponibles seulement',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RechercheMenu::class,
            'method' => 'GET',
            // Une recherche ne modifie rien : son URL reste partageable.
            'csrf_protection' => false,
            'allow_extra_fields' => true,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
