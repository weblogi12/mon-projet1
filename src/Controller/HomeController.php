<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\ClientRepository;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $indexPath = $projectDir . '/public/index.html';

        if (!file_exists($indexPath)) {
            return new Response('Fichier index.html introuvable.', 500);
        }

        return new Response(file_get_contents($indexPath));
    }
}
