<?php

namespace App\Controller\Admin;

use App\Entity\Screening;
use App\Form\ScreeningType;
use App\Repository\ScreeningRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/screening')]
class ScreeningController extends AbstractController
{
    #[Route('/', name: 'app_admin_screening_index', methods: ['GET'])]
    public function index(ScreeningRepository $screeningRepository): Response
    {
        return $this->render('admin/screening/index.html.twig', [
            'screenings' => $screeningRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_admin_screening_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $screening = new Screening();
        $form = $this->createForm(ScreeningType::class, $screening);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($screening);
            $entityManager->flush();

            $this->addFlash('success', 'Screening added successfully!');
            return $this->redirectToRoute('app_admin_screening_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/screening/new.html.twig', [
            'screening' => $screening,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_screening_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Screening $screening, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ScreeningType::class, $screening);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            // 🚨 THE FIX IS HERE 🚨
            // 1. Get the DateTime object from the $date property (which the form updated)
            $dateTimeObject = $screening->getDate();
            
            // 2. Extract the time as a string (e.g., "14:30:00")
            //    We'll use a 24-hour format (H:i:s) for consistency in the database string field.
            $timeString = $dateTimeObject->format('H:i:s');
            
            // 3. Manually set the separate $time string property on the entity
            $screening->setTime($timeString);
            // ---------------------

            $entityManager->flush();

            $this->addFlash('success', 'Screening updated successfully.');

            return $this->redirectToRoute('app_admin_screening_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/screening/edit.html.twig', [
            // CHANGE THIS LINE: Call ->createView() on the form object
            'form' => $form->createView(), 
            // Also ensure the 'screening' object is passed, if needed by the template (it's not, based on your template, but good practice)
            'screening' => $screening,
        ]);}

    #[Route('/{id}', name: 'app_admin_screening_delete', methods: ['POST'])]
    public function delete(Request $request, Screening $screening, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $screening->getId(), $request->request->get('_token'))) {
            $entityManager->remove($screening);
            $entityManager->flush();
            $this->addFlash('success', 'Screening deleted successfully!');
        }

        return $this->redirectToRoute('app_admin_screening_index', [], Response::HTTP_SEE_OTHER);
    }
}
