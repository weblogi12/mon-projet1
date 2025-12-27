<?php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    // Trouver les derniers clients
    public function findRecentClients(int $limit = 5): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    // Statistiques par type de client
    public function countByType(): array
    {
        $results = $this->createQueryBuilder('c')
            ->select('c.typeClient as type, COUNT(c.id) as count')
            ->groupBy('c.typeClient')
            ->getQuery()
            ->getResult();

        $stats = [
            'particulier' => 0,
            'professionnel' => 0,
            'entreprise' => 0
        ];

        foreach ($results as $result) {
            $stats[$result['type']] = $result['count'];
        }

        return $stats;
    }

    // Générer une référence unique
    public function generateReference(): string
    {
        $year = date('Y');
        $month = date('m');

        $count = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.createdAt >= :debutMois')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->getQuery()
            ->getSingleScalarResult();

        $numero = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        return "CLT-{$year}{$month}-{$numero}";
    }

    // Compter les clients par ville
    public function countByVille(): array
    {
        $results = $this->createQueryBuilder('c')
            ->select('c.ville, COUNT(c.id) as count')
            ->where('c.ville IS NOT NULL')
            ->groupBy('c.ville')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach ($results as $result) {
            $ville = $result['ville'] ?: 'Non spécifiée';
            $stats[$ville] = $result['count'];
        }

        return $stats;
    }

    // Compter les nouveaux clients ce mois-ci
    public function countNewThisMonth(): int
    {
        $debutMois = new \DateTime('first day of this month');

        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.createdAt >= :debutMois')
            ->setParameter('debutMois', $debutMois)
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Rechercher des clients par nom, email ou téléphone
    public function search(string $term): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.nom LIKE :term')
            ->orWhere('c.prenom LIKE :term')
            ->orWhere('c.email LIKE :term')
            ->orWhere('c.telephone LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Trouver un client par référence
    public function findByReference(string $reference): ?Client
    {
        return $this->createQueryBuilder('c')
            ->where('c.reference = :reference')
            ->setParameter('reference', $reference)
            ->getQuery()
            ->getOneOrNullResult();
    }

    // Récupérer tous les clients avec pagination
    public function findAllPaginated(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    // Compter le nombre total de clients
    public function countTotal(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Trouver les clients par type
    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.typeClient = :type')
            ->setParameter('type', $type)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Trouver les clients créés dans une période donnée
    public function findByDateRange(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.createdAt BETWEEN :dateDebut AND :dateFin')
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Statistiques globales des clients
    public function getStatisticsGlobales(): array
    {
        return [
            'total' => $this->countTotal(),
            'nouveauCeMois' => $this->countNewThisMonth(),
            'parType' => $this->countByType(),
            'parVille' => $this->countByVille(),
        ];
    }

    // Trouver les clients d'une ville spécifique
    public function findByVille(string $ville): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.ville = :ville')
            ->setParameter('ville', $ville)
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Vérifier si un email existe déjà
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.email = :email')
            ->setParameter('email', $email);

        if ($excludeId !== null) {
            $qb->andWhere('c.id != :excludeId')
               ->setParameter('excludeId', $excludeId);
        }

        return $qb->getQuery()->getSingleScalarResult() > 0;
    }

    // Trouver les clients actifs (si vous avez un champ status)
    public function findActive(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'actif')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Exporter les données clients (retourne un tableau simple)
    public function exportData(): array
    {
        $clients = $this->findAll();
        $data = [];

        foreach ($clients as $client) {
            $data[] = [
                'reference' => $client->getReference(),
                'nom' => $client->getNom(),
                'prenom' => $client->getPrenom(),
                'email' => $client->getEmail(),
                'telephone' => $client->getTelephone(),
                'ville' => $client->getVille(),
                'type' => $client->getTypeClient(),
                'date_creation' => $client->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $data;
    }
}
