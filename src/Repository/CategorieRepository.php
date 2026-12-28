<?php

namespace App\Repository;

use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * Les catégories avec leurs plats. Un critère vide ne filtre rien.
     *
     * @return Categorie[]
     */
    public function findAvecPlats(?string $nom = null, ?string $categorie = null, ?string $prixMax = null, ?string $disponible = null): array
    {
        $conditions = [];
        $parametres = [];

        if ($nom) {
            $conditions[] = 'LOWER(p.nom) LIKE LOWER(:nom)';
            $parametres['nom'] = '%'.$nom.'%';
        }
        if ($categorie) {
            $conditions[] = 'c.id = :categorie';
            $parametres['categorie'] = (int) $categorie;
        }
        if (is_numeric($prixMax)) {
            $conditions[] = 'p.prix <= :prixMax';
            $parametres['prixMax'] = (float) $prixMax;
        }
        if ($disponible) {
            $conditions[] = 'p.disponible = true';
        }

        $where = $conditions ? 'WHERE '.implode(' AND ', $conditions) : '';

        $query = $this->getEntityManager()->createQuery("
            SELECT c, p
            FROM App\Entity\Categorie c
            JOIN c.plats p
            $where
            ORDER BY c.nom ASC, p.nom ASC
        ");
        // Les valeurs passent par des paramètres : pas d'injection SQL possible
        $query->setParameters($parametres);

        return $query->getResult();
    }
}
