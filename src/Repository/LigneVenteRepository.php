<?php

namespace App\Repository;

use App\Entity\LigneVente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LigneVenteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneVente::class);
    }

    /**
     * Trouver toutes les lignes d'une vente
     */
    public function findByVenteId(int $venteId): array
    {
        return $this->createQueryBuilder('lv')
            ->where('lv.venteId = :venteId')
            ->setParameter('venteId', $venteId)
            ->orderBy('lv.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver toutes les lignes d'un produit
     */
    public function findByProduitId(int $produitId): array
    {
        return $this->createQueryBuilder('lv')
            ->where('lv.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->orderBy('lv.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calculer le total d'une vente
     */
    public function calculateTotalForVente(int $venteId): array
    {
        $result = $this->createQueryBuilder('lv')
            ->select([
                'SUM(lv.montantHt) as total_ht',
                'SUM(lv.montantTva) as total_tva',
                'SUM(lv.montantTtc) as total_ttc',
                'SUM(lv.remiseMontant) as total_remise',
                'COUNT(lv.id) as nombre_articles'
            ])
            ->where('lv.venteId = :venteId')
            ->setParameter('venteId', $venteId)
            ->getQuery()
            ->getSingleResult();

        return [
            'total_ht' => (float) ($result['total_ht'] ?? 0),
            'total_tva' => (float) ($result['total_tva'] ?? 0),
            'total_ttc' => (float) ($result['total_ttc'] ?? 0),
            'total_remise' => (float) ($result['total_remise'] ?? 0),
            'nombre_articles' => (int) ($result['nombre_articles'] ?? 0)
        ];
    }

    /**
     * Calculer les statistiques d'un produit
     */
    public function getProduitStatistics(int $produitId): array
    {
        $result = $this->createQueryBuilder('lv')
            ->select([
                'COUNT(DISTINCT lv.venteId) as nombre_ventes',
                'SUM(lv.quantite) as quantite_vendue',
                'SUM(lv.montantTtc) as chiffre_affaires',
                'AVG(lv.quantite) as quantite_moyenne',
                'AVG(lv.prixUnitaireHt) as prix_moyen'
            ])
            ->where('lv.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->getQuery()
            ->getSingleResult();

        return [
            'nombre_ventes' => (int) ($result['nombre_ventes'] ?? 0),
            'quantite_vendue' => (float) ($result['quantite_vendue'] ?? 0),
            'chiffre_affaires' => (float) ($result['chiffre_affaires'] ?? 0),
            'quantite_moyenne' => (float) ($result['quantite_moyenne'] ?? 0),
            'prix_moyen' => (float) ($result['prix_moyen'] ?? 0)
        ];
    }

    /**
     * Trouver les produits les plus vendus
     */
    public function findTopProduits(int $limit = 10): array
    {
        return $this->createQueryBuilder('lv')
            ->select([
                'lv.produitId',
                'SUM(lv.quantite) as total_quantite',
                'SUM(lv.montantTtc) as total_ttc'
            ])
            ->groupBy('lv.produitId')
            ->orderBy('total_quantite', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les ventes d'une période pour un produit
     */
    public function findVentesByProduitAndDateRange(
        int $produitId,
        \DateTimeInterface $dateDebut,
        \DateTimeInterface $dateFin
    ): array {
        // Cette méthode nécessite une jointure avec la table ventes
        // Pour l'instant, retourne les lignes de vente
        // La jointure sera implémentée plus tard
        return $this->createQueryBuilder('lv')
            ->where('lv.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->orderBy('lv.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calculer les totaux pour plusieurs ventes
     */
    public function calculateTotalsForVentes(array $venteIds): array
    {
        if (empty($venteIds)) {
            return [
                'total_ht' => 0,
                'total_tva' => 0,
                'total_ttc' => 0,
                'nombre_articles' => 0
            ];
        }

        $result = $this->createQueryBuilder('lv')
            ->select([
                'SUM(lv.montantHt) as total_ht',
                'SUM(lv.montantTva) as total_tva',
                'SUM(lv.montantTtc) as total_ttc',
                'SUM(lv.quantite) as total_quantite'
            ])
            ->where('lv.venteId IN (:venteIds)')
            ->setParameter('venteIds', $venteIds)
            ->getQuery()
            ->getSingleResult();

        return [
            'total_ht' => (float) ($result['total_ht'] ?? 0),
            'total_tva' => (float) ($result['total_tva'] ?? 0),
            'total_ttc' => (float) ($result['total_ttc'] ?? 0),
            'total_quantite' => (float) ($result['total_quantite'] ?? 0)
        ];
    }

    /**
     * Trouver les ventes avec un produit spécifique
     */
    public function findVentesByProduit(int $produitId): array
    {
        return $this->createQueryBuilder('lv')
            ->select('DISTINCT lv.venteId')
            ->where('lv.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->getQuery()
            ->getResult();
    }

    /**
     * Supprimer toutes les lignes d'une vente
     */
    public function deleteByVenteId(int $venteId): int
    {
        return $this->createQueryBuilder('lv')
            ->delete()
            ->where('lv.venteId = :venteId')
            ->setParameter('venteId', $venteId)
            ->getQuery()
            ->execute();
    }

    /**
     * Mettre à jour les prix d'un produit dans toutes les lignes
     * (utile quand un produit change de prix)
     */
    public function updatePrixForProduit(int $produitId, float $nouveauPrixHt, float $nouveauTauxTva = 20.0): int
    {
        $lignes = $this->findByProduitId($produitId);
        $updated = 0;

        $entityManager = $this->getEntityManager();

        foreach ($lignes as $ligne) {
            // Ne mettre à jour que les lignes qui n'ont pas été modifiées manuellement
            // (on pourrait ajouter un flag pour marquer les modifications manuelles)
            $ligne->setPrixUnitaireHt(number_format($nouveauPrixHt, 2, '.', ''));
            $ligne->setTauxTva(number_format($nouveauTauxTva, 2, '.', ''));
            $ligne->calculateMontants();
            $updated++;
        }

        if ($updated > 0) {
            $entityManager->flush();
        }

        return $updated;
    }

    /**
     * Statistiques par jour pour un produit
     */
    public function getDailyStatistics(int $produitId, int $days = 30): array
    {
        $date = new \DateTime("-$days days");

        return $this->createQueryBuilder('lv')
            ->select([
                'DATE(lv.createdAt) as date',
                'SUM(lv.quantite) as quantite',
                'SUM(lv.montantTtc) as chiffre_affaires',
                'COUNT(DISTINCT lv.venteId) as nombre_ventes'
            ])
            ->where('lv.produitId = :produitId')
            ->andWhere('lv.createdAt >= :date')
            ->setParameter('produitId', $produitId)
            ->setParameter('date', $date)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les lignes avec remise
     */
    public function findWithDiscount(): array
    {
        return $this->createQueryBuilder('lv')
            ->where('lv.remisePourcent > 0')
            ->orWhere('lv.remiseMontant > 0')
            ->orderBy('lv.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calculer le montant total des remises
     */
    public function calculateTotalDiscount(): float
    {
        $result = $this->createQueryBuilder('lv')
            ->select('SUM(lv.remiseMontant) as total_remise')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Export des données pour une vente
     */
    public function exportForVente(int $venteId): array
    {
        $lignes = $this->findByVenteId($venteId);
        $data = [];

        foreach ($lignes as $ligne) {
            $data[] = [
                'produit_id' => $ligne->getProduitId(),
                'quantite' => (float) $ligne->getQuantite(),
                'prix_unitaire_ht' => (float) $ligne->getPrixUnitaireHt(),
                'prix_unitaire_ttc' => (float) $ligne->getPrixUnitaireTtc(),
                'taux_tva' => (float) $ligne->getTauxTva(),
                'montant_ht' => (float) $ligne->getMontantHt(),
                'montant_tva' => (float) $ligne->getMontantTva(),
                'montant_ttc' => (float) $ligne->getMontantTtc(),
                'remise_pourcent' => (float) $ligne->getRemisePourcent(),
                'remise_montant' => (float) $ligne->getRemiseMontant(),
                'created_at' => $ligne->getCreatedAt()->format('Y-m-d H:i:s')
            ];
        }

        return $data;
    }

    /**
     * Rechercher des lignes de vente
     */
    public function search(string $term, int $limit = 50): array
    {
        // Cette recherche pourrait être étendue avec des jointures
        // Pour l'instant, recherche sur les IDs uniquement
        if (is_numeric($term)) {
            return $this->createQueryBuilder('lv')
                ->where('lv.venteId = :venteId')
                ->orWhere('lv.produitId = :produitId')
                ->setParameter('venteId', (int) $term)
                ->setParameter('produitId', (int) $term)
                ->orderBy('lv.createdAt', 'DESC')
                ->setMaxResults($limit)
                ->getQuery()
                ->getResult();
        }

        return [];
    }
}
