<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestDBController extends AbstractController
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/test', name: 'app_test')]
    public function testConnection(): Response
    {
        return new JsonResponse(['message' => 'Test endpoint', 'status' => 'OK']);
    }

    #[Route('/test/db/databases', name: 'app_test_db_databases')]
    public function databases(): JsonResponse
    {
        $connection = $this->entityManager->getConnection();
        $databases = $connection->executeQuery('SHOW DATABASES')->fetchAllAssociative();

        return $this->json([
            'success' => true,
            'count' => count($databases),
            'databases' => $databases
        ]);
    }

   #[Route('/test/db/tables', name: 'app_test_db_tables')]
public function tables(): JsonResponse
{
    $connection = $this->entityManager->getConnection();

    try {
        // Liste les tables de la base SYGES
        $tables = $connection->executeQuery('SHOW TABLES FROM SYGES')->fetchAllAssociative();

        return $this->json([
            'success' => true,
            'database' => 'SYGES',
            'count' => count($tables),
            'tables' => $tables,
            'table_names' => array_column($tables, 'Tables_in_SYGES')
        ]);

    } catch (\Exception $e) {
        // Si SYGES n'existe pas, vérifiez les bases disponibles
        $databases = $connection->executeQuery('SHOW DATABASES')->fetchAllAssociative();

        return $this->json([
            'success' => false,
            'error' => $e->getMessage(),
            'available_databases' => array_column($databases, 'Database'),
            'suggestion' => 'La base SYGES n\'existe peut-être pas. Créez-la avec: php bin/console doctrine:database:create'
        ]);
    }
}
}
