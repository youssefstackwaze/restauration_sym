<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Form\CommandeType;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
class CommandeController extends AbstractController
{
    #[Route('', name: 'admin_commandes', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $commandeRepository): Response
    {
        $statut = $request->query->get('statut');
        $criteres = $statut ? ['status' => $statut] : [];

        return $this->render('admin/commande/index.html.twig', [
            'commandes' => $commandeRepository->findBy($criteres, ['id' => 'DESC']),
            'statut' => $statut,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'admin_commande', methods: ['GET', 'POST'])]
    public function show(Request $request, Commande $commande, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le statut est à jour.');

            return $this->redirectToRoute('admin_commande', ['id' => $commande->getId()]);
        }

        return $this->render('admin/commande/show.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_commande_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function delete(Commande $commande, EntityManagerInterface $entityManager): Response
    {
        // Les lignes de la commande sont supprimées avec elle (orphanRemoval)
        $entityManager->remove($commande);
        $entityManager->flush();
        $this->addFlash('success', 'Commande supprimée.');

        return $this->redirectToRoute('admin_commandes');
    }
}
