<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ItemRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ItemRepository $items, CategoryRepository $categories): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin');
        }

        // Visitors who are not logged in only see the presentation page.
        if (!$this->isGranted('ROLE_USER')) {
            return $this->render('public/landing.html.twig');
        }

        return $this->render('public/home.html.twig', [
            'latest' => $items->search(null, null, null, true, true),
            'lostCount' => $items->count(['status' => 'lost', 'resolved' => false, 'reviewStatus' => 'approved']),
            'foundCount' => $items->count(['status' => 'found', 'resolved' => false, 'reviewStatus' => 'approved']),
            'resolvedCount' => $items->count(['resolved' => true, 'reviewStatus' => 'approved']),
            'categories' => $categories->findAll(),
        ]);
    }
}