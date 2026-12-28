<?php

namespace App\Controller;

use App\Entity\Plat;
use App\Repository\CategorieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MenuController extends AbstractController
{
    #[Route('/', name: 'app_menu', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categorieRepository): Response
    {
        // Critères de recherche, lus dans l'URL : /?nom=tarte&prixMax=10
        $nom = $request->query->get('nom');
        $categorie = $request->query->get('categorie');
        $prixMax = $request->query->get('prixMax');
        $disponible = $request->query->get('disponible');

        return $this->render('menu/index.html.twig', [
            'categories' => $categorieRepository->findAvecPlats($nom, $categorie, $prixMax, $disponible),
            'toutes_les_categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'recherche_active' => $nom || $categorie || $prixMax || $disponible,
        ]);
    }

    #[Route('/plats/{id<\d+>}', name: 'app_plat_show', methods: ['GET'])]
    public function show(Plat $plat): Response
    {
        return $this->render('plat/show.html.twig', [
            'plat' => $plat,
        ]);
    }
}
