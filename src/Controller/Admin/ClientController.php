<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\ClientType;
use App\Repository\CommandeRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/clients')]
#[IsGranted('ROLE_ADMIN')]
class ClientController extends AbstractController
{
    #[Route('', name: 'admin_clients', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/client/index.html.twig', [
            'clients' => $userRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'admin_client', methods: ['GET', 'POST'])]
    public function show(Request $request, User $client, EntityManagerInterface $entityManager, CommandeRepository $commandeRepository): Response
    {
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Client enregistré.');

            return $this->redirectToRoute('admin_client', ['id' => $client->getId()]);
        }

        if ($form->isSubmitted()) {
            // Formulaire invalide : on recharge le client depuis la base. Sinon un admin
            // qui se trompe sur son propre email serait déconnecté.
            $entityManager->refresh($client);
        }

        return $this->render('admin/client/show.html.twig', [
            'client' => $client,
            'form' => $form,
            'commandes' => $commandeRepository->findBy(['client' => $client], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_client_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function delete(User $client, EntityManagerInterface $entityManager): Response
    {
        if (in_array('ROLE_ADMIN', $client->getRoles())) {
            $this->addFlash('error', 'Un compte administrateur ne peut pas être supprimé.');

            return $this->redirectToRoute('admin_clients');
        }

        try {
            $entityManager->remove($client);
            $entityManager->flush();
            $this->addFlash('success', 'Client supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Ce client a des commandes ou des réservations : son compte ne peut pas être supprimé.');
        }

        return $this->redirectToRoute('admin_clients');
    }
}
