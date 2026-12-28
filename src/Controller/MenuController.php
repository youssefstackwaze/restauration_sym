<?php

namespace App\Controller;

use App\Form\RechercheMenu;
use App\Form\RechercheMenuType;
use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

class MenuController extends AbstractController
{
    #[Route('/', name: 'app_menu', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categorieRepository, FormFactoryInterface $formFactory): Response
    {
        $recherche = new RechercheMenu();
        // Sans nom de formulaire, les URL restent simples : /?nom=tarte&prixMax=10
        $form = $formFactory->createNamed('', RechercheMenuType::class, $recherche)->handleRequest($request);

        // Des critères invalides sont signalés, et le menu complet reste affiché.
        if ($form->isSubmitted() && !$form->isValid()) {
            $recherche = new RechercheMenu();
        }

        return $this->render('menu/index.html.twig', [
            'categories' => $categorieRepository->findAvecPlats($recherche),
            'form' => $form,
            'recherche_active' => !$recherche->estVide(),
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
