<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangementMotDePasseType;
use App\Form\CoordonneesType;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/compte')]
#[IsGranted('ROLE_USER')]
class CompteController extends AbstractController
{
    #[Route('', name: 'app_compte', methods: ['GET', 'POST'])]
    public function profil(#[CurrentUser] User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CoordonneesType::class, $user)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Vos coordonnées sont à jour.');

            return $this->redirectToRoute('app_compte', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('compte/profil.html.twig', ['form' => $form]);
    }

    #[Route('/mot-de-passe', name: 'app_compte_mot_de_passe', methods: ['GET', 'POST'])]
    public function motDePasse(
        #[CurrentUser] User $user,
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(ChangementMotDePasseType::class)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, $form->get('nouveau')->getData()));
            $entityManager->flush();
            $this->addFlash('success', 'Votre mot de passe est modifié.');

            return $this->redirectToRoute('app_compte', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('compte/mot_de_passe.html.twig', ['form' => $form]);
    }

    #[Route('/commandes', name: 'app_compte_commandes', methods: ['GET'])]
    public function commandes(#[CurrentUser] User $user, CommandeRepository $commandeRepository): Response
    {
        return $this->render('compte/commandes.html.twig', [
            'commandes' => $commandeRepository->findBy(['client' => $user], ['id' => 'DESC']),
        ]);
    }

    #[Route('/commandes/{id}', name: 'app_compte_commande', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function commande(int $id, #[CurrentUser] User $user, CommandeRepository $commandeRepository): Response
    {
        // Le filtre sur le client empêche de lire la commande d'un autre.
        $commande = $commandeRepository->findOneBy(['id' => $id, 'client' => $user])
            ?? throw $this->createNotFoundException('Commande introuvable.');

        return $this->render('compte/commande.html.twig', ['commande' => $commande]);
    }
}
