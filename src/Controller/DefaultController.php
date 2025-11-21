<?php
// src/Controller/DefaultController.php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DefaultController extends AbstractController
{
    #[Route('/', name: 'app_homepage')] // <-- This is the route name used for redirect
    public function index(): Response
    {
        // This should render your user dashboard template (e.g., base.html.twig)
        return $this->render('base.html.twig', [
            'controller_name' => 'DefaultController',
        ]);
    }
}