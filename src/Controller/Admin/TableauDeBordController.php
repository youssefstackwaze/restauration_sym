<?php

namespace App\Controller\Admin;

use App\Service\Statistiques;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class TableauDeBordController extends AbstractController
{
    #[Route('', name: 'admin_tableau_de_bord', methods: ['GET'])]
    public function index(Statistiques $statistiques): Response
    {
        return $this->render('admin/tableau_de_bord.html.twig', ['stats' => $statistiques->calculer()]);
    }
}
