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
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/plats')]
#[IsGranted('ROLE_ADMIN')]
class PlatController extends AbstractController
{
    #[Route('', name: 'admin_plats', methods: ['GET'])]
    public function index(PlatRepository $platRepository): Response
    {
        return $this->render('admin/plat/index.html.twig', [
            'plats' => $platRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_plat_creer', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, PhotoPlat $photoPlat): Response
    {
        $plat = new Plat();
        $plat->setDisponible(true);
        $form = $this->createForm(PlatType::class, $plat);
        $form->remove('supprimerPhoto'); // un nouveau plat n'a pas encore de photo
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            if ($photo) {
                $plat->setImage($photoPlat->enregistrer($photo));
            }

            $entityManager->persist($plat);
            $entityManager->flush();
            $this->addFlash('success', 'Plat enregistré.');

            return $this->redirectToRoute('admin_plats');
        }

        return $this->render('admin/plat/new.html.twig', [
            'plat' => $plat,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'admin_plat_modifier', methods: ['GET', 'POST'])]
    public function edit(Request $request, Plat $plat, EntityManagerInterface $entityManager, PhotoPlat $photoPlat): Response
    {
        $form = $this->createForm(PlatType::class, $plat);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ancienneImage = $plat->getImage();
            $photo = $form->get('photo')->getData();

            if ($photo) {
                $plat->setImage($photoPlat->enregistrer($photo));
            } elseif ($form->get('supprimerPhoto')->getData()) {
                $plat->setImage(null);
            }

            $entityManager->flush();

            // La photo remplacée ou retirée ne sert plus
            if ($ancienneImage !== $plat->getImage()) {
                $photoPlat->supprimer($ancienneImage);
            }
            $this->addFlash('success', 'Plat enregistré.');

            return $this->redirectToRoute('admin_plats');
        }

        return $this->render('admin/plat/edit.html.twig', [
            'plat' => $plat,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_plat_supprimer', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function delete(Plat $plat, EntityManagerInterface $entityManager, PhotoPlat $photoPlat): Response
    {
        try {
            $entityManager->remove($plat);
            $entityManager->flush();
            $photoPlat->supprimer($plat->getImage());
            $this->addFlash('success', 'Plat supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Ce plat figure dans des commandes : rendez-le plutôt indisponible.');
        }

        return $this->redirectToRoute('admin_plats');
    }
}
