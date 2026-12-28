<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Form\RechercheMenu;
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
     * Les catégories qui contiennent au moins un plat répondant à la recherche, avec ces plats déjà chargés.
     *
     * @return Categorie[]
     */
    public function findAvecPlats(RechercheMenu $recherche = new RechercheMenu()): array
    {
        $requete = $this->createQueryBuilder('c')
            ->addSelect('p')
            ->innerJoin('c.plats', 'p')
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('p.nom', 'ASC');

        if (null !== $recherche->nom) {
            // « % » et « _ » sont cherchés tels quels, pas comme jokers.
            $requete->andWhere('LOWER(p.nom) LIKE LOWER(:nom)')
                ->setParameter('nom', '%'.addcslashes($recherche->nom, '%_\\').'%');
        }
        if (null !== $recherche->categorie) {
            $requete->andWhere('c = :categorie')->setParameter('categorie', $recherche->categorie);
        }
        if (null !== $recherche->prixMax) {
            $requete->andWhere('p.prix <= :prixMax')->setParameter('prixMax', $recherche->prixMax);
        }
        if ($recherche->disponible) {
            $requete->andWhere('p.disponible = true');
        }

        return $requete->getQuery()->getResult();
    }

//    /**
//     * @return Categorie[] Returns an array of Categorie objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Categorie
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
