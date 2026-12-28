<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Form\ChangementMotDePasseType;
use App\Form\CoordonneesType;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/compte')]
#[IsGranted('ROLE_USER')]
class CompteController extends AbstractController
{
    #[Route('', name: 'app_compte', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CoordonneesType::class, $this->getUser());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Vos coordonnées sont à jour.');

            return $this->redirectToRoute('app_compte');
        }

        return $this->render('compte/profil.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/mot-de-passe', name: 'app_compte_mot_de_passe', methods: ['GET', 'POST'])]
    public function motDePasse(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ChangementMotDePasseType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            $nouveau = $form->get('nouveau')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $nouveau));
            $entityManager->flush();
            $this->addFlash('success', 'Votre mot de passe est modifié.');

            return $this->redirectToRoute('app_compte');
        }

        return $this->render('compte/mot_de_passe.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/commandes', name: 'app_compte_commandes', methods: ['GET'])]
    public function commandes(CommandeRepository $commandeRepository): Response
    {
        return $this->render('compte/commandes.html.twig', [
            'commandes' => $commandeRepository->findBy(['client' => $this->getUser()], ['id' => 'DESC']),
        ]);
    }

    #[Route('/commandes/{id<\d+>}', name: 'app_compte_commande', methods: ['GET'])]
    public function commande(Commande $commande): Response
    {
        // Un client ne peut pas voir la commande d'un autre
        if ($commande->getClient() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        return $this->render('compte/commande.html.twig', [
            'commande' => $commande,
        ]);
    }
}
