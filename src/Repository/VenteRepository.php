<?php

namespace App\Repository;

use App\Entity\Vente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class VenteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vente::class);
    }

    /**
     * Générer un numéro de ticket unique
     */
    public function generateNumeroTicket(): string
    {
        $date = date('Ymd');

        $count = $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.dateVente >= :debutJour')
            ->setParameter('debutJour', new \DateTime('today'))
            ->getQuery()
            ->getSingleScalarResult();

        $numero = str_pad($count + 1, 6, '0', STR_PAD_LEFT);
        return "TKT-{$date}-{$numero}";
    }

    /**
     * Trouver une vente par numéro de ticket
     */
    public function findByNumeroTicket(string $numeroTicket): ?Vente
    {
        return $this->createQueryBuilder('v')
            ->where('v.numeroTicket = :numeroTicket')
            ->setParameter('numeroTicket', $numeroTicket)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouver les ventes récentes
     */
    public function findRecentVentes(int $limit = 10): array
    {
        return $this->createQueryBuilder('v')
            ->orderBy('v.dateVente', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter le nombre total de ventes
     */
    public function countTotal(): int
    {
        return $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Calculer le chiffre d'affaires d'aujourd'hui
     */
    public function calculateCAJour(): float
    {
        $result = $this->createQueryBuilder('v')
            ->select('SUM(v.montantTotal) as ca')
            ->where('v.dateVente >= :debutJour')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutJour', new \DateTime('today'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le chiffre d'affaires du mois
     */
    public function calculateCAMois(): float
    {
        $result = $this->createQueryBuilder('v')
            ->select('SUM(v.montantTotal) as ca')
            ->where('v.dateVente >= :debutMois')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le chiffre d'affaires de l'année
     */
    public function calculateCAYear(): float
    {
        $result = $this->createQueryBuilder('v')
            ->select('SUM(v.montantTotal) as ca')
            ->where('v.dateVente >= :debutAnnee')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutAnnee', new \DateTime('first day of January this year'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Compter les ventes par statut
     */
    public function countByStatut(): array
    {
        $results = $this->createQueryBuilder('v')
            ->select('v.statut, COUNT(v.id) as count')
            ->groupBy('v.statut')
            ->getQuery()
            ->getResult();

        $stats = [
            'en_cours' => 0,
            'validee' => 0,
            'annulee' => 0
        ];

        foreach ($results as $result) {
            $stats[$result['statut']] = $result['count'];
        }

        return $stats;
    }

    /**
     * Trouver les ventes par statut
     */
    public function findByStatut(string $statut): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les ventes d'un client
     */
    public function findByClient(int $clientId): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.clientId = :clientId')
            ->setParameter('clientId', $clientId)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les ventes d'une période
     */
    public function findByDateRange(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.dateVente BETWEEN :dateDebut AND :dateFin')
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les ventes du jour
     */
    public function countVentesJour(): int
    {
        return $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.dateVente >= :debutJour')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutJour', new \DateTime('today'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compter les ventes du mois
     */
    public function countVentesMois(): int
    {
        return $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.dateVente >= :debutMois')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Statistiques par mode de paiement
     */
    public function countByModePaiement(): array
    {
        $results = $this->createQueryBuilder('v')
            ->select('v.modePaiement, COUNT(v.id) as count, SUM(v.montantTotal) as total')
            ->where('v.statut = :statut')
            ->setParameter('statut', 'validee')
            ->groupBy('v.modePaiement')
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach ($results as $result) {
            $stats[$result['modePaiement']] = [
                'count' => $result['count'],
                'total' => (float) $result['total']
            ];
        }

        return $stats;
    }

    /**
     * Statistiques par type de vente
     */
    public function countByTypeVente(): array
    {
        $results = $this->createQueryBuilder('v')
            ->select('v.typeVente, COUNT(v.id) as count, SUM(v.montantTotal) as total')
            ->where('v.statut = :statut')
            ->setParameter('statut', 'validee')
            ->groupBy('v.typeVente')
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach ($results as $result) {
            $stats[$result['typeVente']] = [
                'count' => $result['count'],
                'total' => (float) $result['total']
            ];
        }

        return $stats;
    }

    /**
     * Calculer le panier moyen
     */
    public function calculatePanierMoyen(): float
    {
        $count = $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.statut = :statut')
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        if ($count == 0) {
            return 0;
        }

        $total = $this->createQueryBuilder('v')
            ->select('SUM(v.montantTotal)')
            ->where('v.statut = :statut')
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $total / $count;
    }

    /**
     * Trouver les meilleures ventes (montant le plus élevé)
     */
    public function findTopVentes(int $limit = 10): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.statut = :statut')
            ->setParameter('statut', 'validee')
            ->orderBy('v.montantTotal', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques globales
     */
    public function getStatisticsGlobales(): array
    {
        return [
            'ca_jour' => $this->calculateCAJour(),
            'ca_mois' => $this->calculateCAMois(),
            'ca_annee' => $this->calculateCAYear(),
            'ventes_jour' => $this->countVentesJour(),
            'ventes_mois' => $this->countVentesMois(),
            'total_ventes' => $this->countTotal(),
            'par_statut' => $this->countByStatut(),
            'par_mode_paiement' => $this->countByModePaiement(),
            'par_type_vente' => $this->countByTypeVente(),
            'panier_moyen' => $this->calculatePanierMoyen(),
        ];
    }

    /**
     * Rechercher des ventes
     */
    public function search(string $term): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.numeroTicket LIKE :term')
            ->orWhere('v.notes LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver avec pagination
     */
    public function findAllPaginated(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('v')
            ->orderBy('v.dateVente', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Ventes d'aujourd'hui
     */
    public function findVentesJour(): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.dateVente >= :debutJour')
            ->setParameter('debutJour', new \DateTime('today'))
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Alias pour DashboardController (getChiffreAffairesDuJour)
     */
    public function getChiffreAffairesDuJour(): float
    {
        return $this->calculateCAJour();
    }

    /**
     * Alias pour DashboardController (getChiffreAffairesDuMois)
     */
    public function getChiffreAffairesDuMois(): float
    {
        return $this->calculateCAMois();
    }

    /**
     * Alias pour DashboardController (getChiffreAffairesSemaine)
     */
    public function getChiffreAffairesSemaine(): float
    {
        // Calculer depuis 7 jours
        $result = $this->createQueryBuilder('v')
            ->select('SUM(v.montantTotal) as ca')
            ->where('v.dateVente >= :debutSemaine')
            ->andWhere('v.statut = :statut')
            ->setParameter('debutSemaine', new \DateTime('-7 days'))
            ->setParameter('statut', 'validee')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Exporter les données
     */
    public function exportData(): array
    {
        $ventes = $this->findAll();
        $data = [];

        foreach ($ventes as $vente) {
            $data[] = [
                'numero_ticket' => $vente->getNumeroTicket(),
                'date_vente' => $vente->getDateVente()->format('Y-m-d H:i:s'),
                'client_id' => $vente->getClientId(),
                'type_vente' => $vente->getTypeVente(),
                'statut' => $vente->getStatut(),
                'sous_total' => $vente->getSousTotal(),
                'montant_tva' => $vente->getMontantTva(),
                'montant_total' => $vente->getMontantTotal(),
                'montant_paye' => $vente->getMontantPaye(),
                'monnaie_rendue' => $vente->getMonnaieRendue(),
                'mode_paiement' => $vente->getModePaiement(),
            ];
        }

        return $data;
    }
}
