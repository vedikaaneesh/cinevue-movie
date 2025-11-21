<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface; // Required for saving to the database
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Required for hashing the password
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request, 
        UserPasswordHasherInterface $userPasswordHasher, 
        EntityManagerInterface $entityManager
    ): Response
    {
        // 1. Initialize the User object and create the form
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        
        // 2. Handle the submitted form data from the Request
        $form->handleRequest($request);

        // 3. Check if the form was submitted AND is valid (passes constraints like 'not blank', 'min length', etc.)
        if ($form->isSubmitted() && $form->isValid()) {
            
            // 4. Hash the password securely
            $hashedPassword = $userPasswordHasher->hashPassword(
                $user,
                // Get the plain text password from the RepeatedType field
                $form->get('plainPassword')->getData() 
            );
            $user->setPassword($hashedPassword);

            // 5. Assign the default security role
            $user->setRoles(['ROLE_USER']);

            // 6. Tell Doctrine to track the new User object (persisting)
            $entityManager->persist($user);
            
            // 7. Execute the necessary database queries (saving the user)
            $entityManager->flush();
            
            // Optional: Add a flash message for a good user experience on the next page
            $this->addFlash('success', 'Your account has been created successfully! Please sign in.');

            // 8. Redirect the user to the login page
            return $this->redirectToRoute('app_login');
        }

        // Render the form on a GET request or if validation failed on a POST request
        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}