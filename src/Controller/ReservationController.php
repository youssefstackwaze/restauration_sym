<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Enum\StatutReservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/compte/reservations')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('', name: 'app_reservations', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->findBy(['client' => $this->getUser()], ['date' => 'DESC']),
        ]);
    }

    #[Route('/nouvelle', name: 'app_reservation_creer', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $reservation = new Reservation();
        $reservation->setClient($this->getUser());
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Votre réservation est enregistrée. Le restaurant doit encore la confirmer.');

            return $this->redirectToRoute('app_reservations');
        }

        return $this->render('reservation/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_reservation_modifier', methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        // Un client ne peut pas ouvrir la réservation d'un autre
        if ($reservation->getClient() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        if (!$reservation->isModifiable()) {
            $this->addFlash('error', 'Cette réservation ne peut plus être modifiée.');

            return $this->redirectToRoute('app_reservations');
        }

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Votre réservation est modifiée.');

            return $this->redirectToRoute('app_reservations');
        }

        return $this->render('reservation/edit.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/annuler', name: 'app_reservation_annuler', methods: ['POST'])]
    #[IsCsrfTokenValid('submit')]
    public function annuler(Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($reservation->getClient() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        if ($reservation->isAnnulable()) {
            $reservation->setStatut(StatutReservation::Annulee);
            $entityManager->flush();
            $this->addFlash('success', 'Votre réservation est annulée.');
        } else {
            $this->addFlash('error', 'Cette réservation ne peut plus être annulée.');
        }

        return $this->redirectToRoute('app_reservations');
    }
}
