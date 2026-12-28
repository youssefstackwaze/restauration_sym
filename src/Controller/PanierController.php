<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Entity\User;
use App\Service\Panier;
use App\Service\PreparateurCommande;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PanierController extends AbstractController
{
    public function __construct(private Panier $panier)
    {
    }

    #[Route('/panier', name: 'app_panier', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panier/index.html.twig', [
            'lignes' => $this->panier->lignes(),
            'quantite_max' => Panier::QUANTITE_MAX,
        ]);
    }

    #[Route('/panier/ajouter/{id}', name: 'app_panier_ajouter', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function ajouter(Plat $plat): Response
    {
        if ($plat->isDisponible()) {
            $this->panier->ajouter($plat);
            $this->addFlash('success', sprintf('« %s » est dans votre panier.', $plat->getNom()));
        } else {
            $this->addFlash('error', sprintf('« %s » n\'est pas disponible.', $plat->getNom()));
        }

        return $this->redirectToRoute('app_menu', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/panier/modifier/{id}', name: 'app_panier_modifier', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function modifier(int $id, Request $request): Response
    {
        $quantite = filter_var($request->request->getString('quantite'), \FILTER_VALIDATE_INT);

        if (false === $quantite) {
            $this->addFlash('error', 'La quantité doit être un nombre entier.');
        } else {
            $this->panier->definir($id, $quantite);
        }

        return $this->redirectToRoute('app_panier', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/commander', name: 'app_commander', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function recapitulatif(): Response
    {
        $lignes = $this->panier->lignes();
        if (!$lignes) {
            return $this->redirectToRoute('app_panier');
        }

        return $this->render('panier/recapitulatif.html.twig', ['lignes' => $lignes]);
    }

    #[Route('/commander', name: 'app_commander_valider', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    #[IsCsrfTokenValid('submit')]
    public function commander(
        #[CurrentUser] User $client,
        PreparateurCommande $preparateurCommande,
        EntityManagerInterface $entityManager,
    ): Response {
        $lignes = $this->panier->lignes();
        if (!$lignes) {
            return $this->redirectToRoute('app_panier', status: Response::HTTP_SEE_OTHER);
        }

        $commande = new Commande();
        foreach ($lignes as $ligne) {
            $commande->addLigne((new LigneCommande())->setPlat($ligne['plat'])->setQuantite($ligne['quantite']));
        }

        try {
            $preparateurCommande->preparer($commande, $client);
        } catch (UnprocessableEntityHttpException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_panier', status: Response::HTTP_SEE_OTHER);
        }

        $entityManager->persist($commande);
        $entityManager->flush();
        $this->panier->vider();

        $this->addFlash('success', 'Votre commande est enregistrée.');

        return $this->redirectToRoute('app_compte_commande', ['id' => $commande->getId()], Response::HTTP_SEE_OTHER);
    }
}
