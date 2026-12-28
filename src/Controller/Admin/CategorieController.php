<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class CategorieController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'admin_categories', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_categorie_creer', methods: ['GET', 'POST'])]
    public function creer(Request $request): Response
    {
        return $this->formulaire(new Categorie(), $request);
    }

    #[Route('/{id}', name: 'admin_categorie_modifier', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function modifier(Categorie $categorie, Request $request): Response
    {
        return $this->formulaire($categorie, $request);
    }

    #[Route('/{id}/supprimer', name: 'admin_categorie_supprimer', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function supprimer(Categorie $categorie): Response
    {
        try {
            $this->entityManager->remove($categorie);
            $this->entityManager->flush();
            $this->addFlash('success', 'Catégorie supprimée.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Cette catégorie contient encore des plats.');
        }

        return $this->redirectToRoute('admin_categories', status: Response::HTTP_SEE_OTHER);
    }

    private function formulaire(Categorie $categorie, Request $request): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($categorie);
            $this->entityManager->flush();
            $this->addFlash('success', 'Catégorie enregistrée.');

            return $this->redirectToRoute('admin_categories', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/categorie/formulaire.html.twig', ['form' => $form, 'categorie' => $categorie]);
    }
}
