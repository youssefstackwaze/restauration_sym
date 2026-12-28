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
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/clients')]
#[IsGranted('ROLE_ADMIN')]
class ClientController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'admin_clients', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/client/index.html.twig', [
            'clients' => $userRepository->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'admin_client', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function show(User $client, Request $request, CommandeRepository $commandeRepository): Response
    {
        $form = $this->createForm(ClientType::class, $client)->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $this->entityManager->flush();
                $this->addFlash('success', 'Client enregistré.');

                return $this->redirectToRoute('admin_client', ['id' => $client->getId()], Response::HTTP_SEE_OTHER);
            }

            // Un admin qui se trompe sur son propre email serait sinon déconnecté :
            // la session garderait l'email refusé.
            $this->entityManager->refresh($client);
        }

        return $this->render('admin/client/show.html.twig', [
            'client' => $client,
            'form' => $form,
            'commandes' => $commandeRepository->findBy(['client' => $client], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_client_supprimer', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function supprimer(User $client): Response
    {
        if (\in_array('ROLE_ADMIN', $client->getRoles(), true)) {
            $this->addFlash('error', 'Un compte administrateur ne peut pas être supprimé.');

            return $this->redirectToRoute('admin_clients', status: Response::HTTP_SEE_OTHER);
        }

        try {
            $this->entityManager->remove($client);
            $this->entityManager->flush();
            $this->addFlash('success', 'Client supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Ce client a passé des commandes : son compte ne peut pas être supprimé.');
        }

        return $this->redirectToRoute('admin_clients', status: Response::HTTP_SEE_OTHER);
    }
}
