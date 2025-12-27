<?php

namespace App\Repository;

use App\Entity\Facture;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facture::class);
    }

    /**
     * Générer un numéro de facture unique
     */
    public function generateNumeroFacture(): string
    {
        $year = date('Y');
        $month = date('m');

        $count = $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.createdAt >= :debutMois')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->getQuery()
            ->getSingleScalarResult();

        $numero = str_pad($count + 1, 5, '0', STR_PAD_LEFT);
        return "FACT-{$year}{$month}-{$numero}";
    }

    /**
     * Trouver une facture par numéro
     */
    public function findByNumero(string $numeroFacture): ?Facture
    {
        return $this->createQueryBuilder('f')
            ->where('f.numeroFacture = :numero')
            ->setParameter('numero', $numeroFacture)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouver les factures récentes
     */
    public function findRecentFactures(int $limit = 10): array
    {
        return $this->createQueryBuilder('f')
            ->orderBy('f.dateFacture', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les factures d'un client
     */
    public function findByClient(int $clientId): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.clientId = :clientId')
            ->setParameter('clientId', $clientId)
            ->orderBy('f.dateFacture', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les factures impayées
     */
    public function findFacturesImpayees(): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.montantRestant > 0')
            ->andWhere('f.statut != :statut')
            ->setParameter('statut', 'payee')
            ->orderBy('f.dateEcheance', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les factures en retard
     */
    public function findFacturesEnRetard(): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.dateEcheance < :today')
            ->andWhere('f.montantRestant > 0')
            ->andWhere('f.statut != :statut')
            ->setParameter('today', new \DateTime('today'))
            ->setParameter('statut', 'payee')
            ->orderBy('f.dateEcheance', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les factures par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('f.dateFacture', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les factures d'une période
     */
    public function findByDateRange(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.dateFacture BETWEEN :dateDebut AND :dateFin')
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->orderBy('f.dateFacture', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter le nombre total de factures
     */
    public function countTotal(): int
    {
        return $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compter les factures par statut
     */
    public function countByStatut(): array
    {
        $results = $this->createQueryBuilder('f')
            ->select('f.statut, COUNT(f.id) as count')
            ->groupBy('f.statut')
            ->getQuery()
            ->getResult();

        $stats = [
            'brouillon' => 0,
            'validee' => 0,
            'envoyee' => 0,
            'payee' => 0
        ];

        foreach ($results as $result) {
            $stats[$result['statut']] = $result['count'];
        }

        return $stats;
    }

    /**
     * Calculer le chiffre d'affaires facturé
     */
    public function calculateCAFacture(): float
    {
        $result = $this->createQueryBuilder('f')
            ->select('SUM(f.montantTotal) as ca')
            ->where('f.statut IN (:statuts)')
            ->setParameter('statuts', ['validee', 'envoyee', 'payee'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le chiffre d'affaires facturé du mois
     */
    public function calculateCAFactureMois(): float
    {
        $result = $this->createQueryBuilder('f')
            ->select('SUM(f.montantTotal) as ca')
            ->where('f.dateFacture >= :debutMois')
            ->andWhere('f.statut IN (:statuts)')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->setParameter('statuts', ['validee', 'envoyee', 'payee'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le montant total impayé
     */
    public function calculateMontantImpaye(): float
    {
        $result = $this->createQueryBuilder('f')
            ->select('SUM(f.montantRestant) as total')
            ->where('f.montantRestant > 0')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le montant des factures en retard
     */
    public function calculateMontantEnRetard(): float
    {
        $result = $this->createQueryBuilder('f')
            ->select('SUM(f.montantRestant) as total')
            ->where('f.dateEcheance < :today')
            ->andWhere('f.montantRestant > 0')
            ->setParameter('today', new \DateTime('today'))
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Obtenir les statistiques globales
     */
    public function getStatisticsGlobales(): array
    {
        return [
            'total_factures' => $this->countTotal(),
            'par_statut' => $this->countByStatut(),
            'ca_facture' => $this->calculateCAFacture(),
            'ca_facture_mois' => $this->calculateCAFactureMois(),
            'montant_impaye' => $this->calculateMontantImpaye(),
            'montant_en_retard' => $this->calculateMontantEnRetard(),
            'nb_impayees' => count($this->findFacturesImpayees()),
            'nb_en_retard' => count($this->findFacturesEnRetard())
        ];
    }

    /**
     * Trouver avec pagination
     */
    public function findAllPaginated(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('f')
            ->orderBy('f.dateFacture', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Rechercher des factures
     */
    public function search(string $term): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.numeroFacture LIKE :term')
            ->orWhere('f.notes LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('f.dateFacture', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtenir le détail des paiements d'un client
     */
    public function getClientPaymentSummary(int $clientId): array
    {
        $factures = $this->findByClient($clientId);

        $totalFacture = 0;
        $totalPaye = 0;
        $totalRestant = 0;

        foreach ($factures as $facture) {
            $totalFacture += (float) $facture->getMontantTotal();
            $totalPaye += (float) $facture->getMontantPaye();
            $totalRestant += (float) $facture->getMontantRestant();
        }

        return [
            'nb_factures' => count($factures),
            'total_facture' => $totalFacture,
            'total_paye' => $totalPaye,
            'total_restant' => $totalRestant,
            'taux_paiement' => $totalFacture > 0 ? ($totalPaye / $totalFacture) * 100 : 0
        ];
    }

    /**
     * Exporter les données
     */
    public function exportData(): array
    {
        $factures = $this->findAll();
        $data = [];

        foreach ($factures as $facture) {
            $data[] = [
                'numero_facture' => $facture->getNumeroFacture(),
                'date_facture' => $facture->getDateFacture()->format('Y-m-d'),
                'date_echeance' => $facture->getDateEcheance()->format('Y-m-d'),
                'client_id' => $facture->getClientId(),
                'montant_total' => $facture->getMontantTotal(),
                'montant_paye' => $facture->getMontantPaye(),
                'montant_restant' => $facture->getMontantRestant(),
                'statut' => $facture->getStatut()
            ];
        }

        return $data;
    }
}
