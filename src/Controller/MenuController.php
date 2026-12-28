<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

class MenuController extends AbstractController
{
    #[Route('/', name: 'app_menu', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('menu/index.html.twig', [
            'categories' => $categorieRepository->findAvecPlats(),
        ]);
    }

    #[Route('/plats/{id}', name: 'app_plat_show', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function show(int $id, PlatRepository $platRepository): Response
    {
        $plat = $platRepository->find($id) ?? throw $this->createNotFoundException('Plat introuvable.');

        return $this->render('plat/show.html.twig', [
            'plat' => $plat,
        ]);
    }
}
