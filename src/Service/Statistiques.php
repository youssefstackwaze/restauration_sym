<?php

namespace App\Service;

use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\UserRepository;

final class Statistiques
{
    public function __construct(
        private CommandeRepository $commandeRepository,
        private LigneCommandeRepository $ligneCommandeRepository,
        private UserRepository $userRepository,
    ) {
    }

    /**
     * @return array{chiffreAffaires: string, nombreCommandes: int, nombreClients: int, panierMoyen: string, commandesParStatut: list<array{status: string, nombre: int}>, topPlats: list<array{nom: string, quantite: int|string}>}
     */
    public function calculer(): array
    {
        // 1. Nombre total de commandes
        $nombreCommandes = $this->commandeRepository->count([]);

        // 2. Chiffre d'affaires et nombre de commandes, sans les commandes annulées
        $valides = $this->commandeRepository->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.total), 0) AS total, COUNT(c.id) AS nombre')
            ->where('c.status != :annulee')
            ->setParameter('annulee', StatutCommande::Annulee->value)
            ->getQuery()
            ->getSingleResult();
        $chiffreAffaires = (float) $valides['total'];

        // 3. Nombre de clients inscrits
        $nombreClients = $this->userRepository->count([]);

        // 4. Panier moyen, sans les commandes annulées
        $panierMoyen = $valides['nombre'] > 0 ? $chiffreAffaires / $valides['nombre'] : 0;

        // 5. Nombre de commandes pour chaque statut
        $commandesParStatut = $this->commandeRepository->createQueryBuilder('c')
            ->select('c.status AS status, COUNT(c.id) AS nombre')
            ->groupBy('c.status')
            ->getQuery()
            ->getArrayResult();

        // 6. Les 5 plats les plus commandés
        $topPlats = $this->ligneCommandeRepository->createQueryBuilder('l')
            ->select('p.nom AS nom, SUM(l.quantite) AS quantite')
            ->join('l.plat', 'p')
            ->groupBy('p.id, p.nom')
            ->orderBy('quantite', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        return [
            'chiffreAffaires' => number_format($chiffreAffaires, 2, '.', ''),
            'nombreCommandes' => $nombreCommandes,
            'nombreClients' => $nombreClients,
            'panierMoyen' => number_format($panierMoyen, 2, '.', ''),
            'commandesParStatut' => $commandesParStatut,
            'topPlats' => $topPlats,
        ];
    }
}
