<?php

namespace App\Service;

use App\Repository\CommandeRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class Statistiques
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CommandeRepository $commandeRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function calculer(): array
    {
        // Chiffre d'affaires et panier moyen, sans les commandes annulées
        $ventes = $this->entityManager->createQuery("
            SELECT SUM(c.total) AS total, AVG(c.total) AS moyenne
            FROM App\Entity\Commande c
            WHERE c.status != 'annulee'
        ")->getSingleResult();

        // Nombre de commandes pour chaque statut
        $commandesParStatut = $this->entityManager->createQuery('
            SELECT c.status, COUNT(c.id) AS nombre
            FROM App\Entity\Commande c
            GROUP BY c.status
        ')->getResult();

        // Les 5 plats les plus commandés
        $topPlats = $this->entityManager->createQuery('
            SELECT p.nom, SUM(l.quantite) AS quantite
            FROM App\Entity\LigneCommande l
            JOIN l.plat p
            GROUP BY p.id, p.nom
            ORDER BY quantite DESC
        ')->setMaxResults(5)->getResult();

        return [
            'chiffreAffaires' => number_format((float) $ventes['total'], 2, '.', ''),
            'nombreCommandes' => $this->commandeRepository->count(),
            'nombreClients' => $this->userRepository->count(),
            'panierMoyen' => number_format((float) $ventes['moyenne'], 2, '.', ''),
            'commandesParStatut' => $commandesParStatut,
            'topPlats' => $topPlats,
        ];
    }
}
