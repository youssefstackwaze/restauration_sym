<?php

namespace App\Service;

use App\Entity\Plat;
use App\Repository\PlatRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Le panier du visiteur, conservé en session sous la forme [id du plat => quantité].
 */
final class Panier
{
    public const QUANTITE_MAX = 50;
    private const CLE = 'panier';

    public function __construct(
        private RequestStack $requestStack,
        private PlatRepository $platRepository,
    ) {
    }

    public function ajouter(Plat $plat): void
    {
        $this->definir($plat->getId(), ($this->contenu()[$plat->getId()] ?? 0) + 1);
    }

    public function definir(int $platId, int $quantite): void
    {
        $contenu = $this->contenu();

        if ($quantite < 1) {
            unset($contenu[$platId]);
        } else {
            $contenu[$platId] = min($quantite, self::QUANTITE_MAX);
        }

        $this->requestStack->getSession()->set(self::CLE, $contenu);
    }

    public function vider(): void
    {
        $this->requestStack->getSession()->remove(self::CLE);
    }

    public function nombreArticles(): int
    {
        return array_sum($this->contenu());
    }

    /**
     * @return list<array{plat: Plat, quantite: int, total: float}>
     */
    public function lignes(): array
    {
        $contenu = $this->contenu();
        if (!$contenu) {
            return [];
        }

        $lignes = [];
        foreach ($this->platRepository->findBy(['id' => array_keys($contenu)], ['nom' => 'ASC']) as $plat) {
            $quantite = $contenu[$plat->getId()];
            $lignes[] = ['plat' => $plat, 'quantite' => $quantite, 'total' => (float) $plat->getPrix() * $quantite];
        }

        return $lignes;
    }

    /**
     * @return array<int, int>
     */
    private function contenu(): array
    {
        // Ne démarre pas de session pour un visiteur qui n'en a pas encore.
        $request = $this->requestStack->getMainRequest();
        if (!$request?->hasSession() || (!$request->hasPreviousSession() && !$request->getSession()->isStarted())) {
            return [];
        }

        return $request->getSession()->get(self::CLE, []);
    }
}
