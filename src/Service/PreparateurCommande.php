<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\User;
use App\Enum\StatutCommande;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Complète une nouvelle commande (prix, total, client, référence), qu'elle vienne de l'API ou du site.
 */
final class PreparateurCommande
{
    public function preparer(Commande $commande, User $client): void
    {
        $total = 0;

        foreach ($commande->getLignes() as $ligne) {
            $plat = $ligne->getPlat();

            if (!$plat->isDisponible()) {
                throw new UnprocessableEntityHttpException(sprintf('Le plat « %s » n\'est pas disponible.', $plat->getNom()));
            }

            $ligne->setPrixunitaire($plat->getPrix());
            $total += (float) $plat->getPrix() * $ligne->getQuantite();
        }

        $commande->setClient($client);
        $commande->setStatus(StatutCommande::EnAttente->value);
        $commande->setReference('CMD-'.strtoupper(bin2hex(random_bytes(4))));
        $commande->setTotal(number_format($total, 2, '.', ''));
    }
}
