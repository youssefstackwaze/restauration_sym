<?php

namespace App\Controller\Admin;

use App\Entity\Plat;
use App\Form\PlatType;
use App\Repository\PlatRepository;
use App\Service\PhotoPlat;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/plats')]
#[IsGranted('ROLE_ADMIN')]
class PlatController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PhotoPlat $photoPlat,
    ) {
    }

    #[Route('', name: 'admin_plats', methods: ['GET'])]
    public function index(PlatRepository $platRepository): Response
    {
        return $this->render('admin/plat/index.html.twig', [
            'plats' => $platRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_plat_creer', methods: ['GET', 'POST'])]
    public function creer(Request $request): Response
    {
        return $this->formulaire((new Plat())->setDisponible(true), $request);
    }

    #[Route('/{id}', name: 'admin_plat_modifier', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function modifier(Plat $plat, Request $request): Response
    {
        return $this->formulaire($plat, $request);
    }

    #[Route('/{id}/supprimer', name: 'admin_plat_supprimer', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function supprimer(Plat $plat): Response
    {
        try {
            $this->entityManager->remove($plat);
            $this->entityManager->flush();
            $this->photoPlat->supprimer($plat->getImage());
            $this->addFlash('success', 'Plat supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Ce plat figure dans des commandes : rendez-le plutôt indisponible.');
        }

        return $this->redirectToRoute('admin_plats', status: Response::HTTP_SEE_OTHER);
    }

    private function formulaire(Plat $plat, Request $request): Response
    {
        $form = $this->createForm(PlatType::class, $plat)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ancienneImage = $plat->getImage();
            if ($photo = $form->get('photo')->getData()) {
                $plat->setImage($this->photoPlat->enregistrer($photo));
            } elseif ($form->has('supprimerPhoto') && $form->get('supprimerPhoto')->getData()) {
                $plat->setImage(null);
            }

            $this->entityManager->persist($plat);
            $this->entityManager->flush();

            if ($ancienneImage !== $plat->getImage()) {
                $this->photoPlat->supprimer($ancienneImage);
            }
            $this->addFlash('success', 'Plat enregistré.');

            return $this->redirectToRoute('admin_plats', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/plat/formulaire.html.twig', ['form' => $form, 'plat' => $plat]);
    }
}
