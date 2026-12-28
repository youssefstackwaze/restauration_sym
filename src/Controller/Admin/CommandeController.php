<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotNull;

#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class CommandeController extends AbstractController
{
    private const PAR_PAGE = 25;

    #[Route('', name: 'admin_commandes', methods: ['GET'])]
    public function index(
        CommandeRepository $commandeRepository,
        #[MapQueryParameter] ?StatutCommande $statut = null,
        #[MapQueryParameter(options: ['min_range' => 1, 'max_range' => 1000000])] int $page = 1,
    ): Response {
        $criteres = $statut ? ['status' => $statut->value] : [];

        return $this->render('admin/commande/index.html.twig', [
            'commandes' => $commandeRepository->findBy($criteres, ['id' => 'DESC'], self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'statut' => $statut,
            'page' => $page,
            'pages' => max(1, (int) ceil($commandeRepository->count($criteres) / self::PAR_PAGE)),
        ]);
    }

    #[Route('/{id}', name: 'admin_commande', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function show(Commande $commande, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createFormBuilder(['statut' => StatutCommande::tryFrom($commande->getStatus())])
            ->add('statut', EnumType::class, [
                'class' => StatutCommande::class,
                'choice_label' => static fn (StatutCommande $statut): string => $statut->libelle(),
                'constraints' => [new NotNull()],
            ])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $commande->setStatus($form->get('statut')->getData()->value);
            $entityManager->flush();
            $this->addFlash('success', 'Le statut est à jour.');

            return $this->redirectToRoute('admin_commande', ['id' => $commande->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/commande/show.html.twig', ['commande' => $commande, 'form' => $form]);
    }
}
