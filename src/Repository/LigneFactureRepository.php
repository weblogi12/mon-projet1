<?php

namespace App\Repository;

use App\Entity\LigneFacture;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LigneFactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneFacture::class);
    }

    /**
     * Trouver toutes les lignes d'une facture
     */
    public function findByFacture(int $factureId): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->orderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les lignes d'une facture
     */
    public function countByFacture(int $factureId): int
    {
        return $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Calculer le montant total HT d'une facture
     */
    public function calculateTotalHt(int $factureId): float
    {
        $result = $this->createQueryBuilder('l')
            ->select('SUM(l.montantHt) as total')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le montant total de TVA d'une facture
     */
    public function calculateTotalTva(int $factureId): float
    {
        $result = $this->createQueryBuilder('l')
            ->select('SUM(l.montantTva) as total')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calculer le montant total TTC d'une facture
     */
    public function calculateTotalTtc(int $factureId): float
    {
        $result = $this->createQueryBuilder('l')
            ->select('SUM(l.montantTtc) as total')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Trouver les lignes par produit
     */
    public function findByProduit(int $produitId): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->orderBy('l.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Supprimer toutes les lignes d'une facture
     */
    public function deleteByFacture(int $factureId): void
    {
        $this->createQueryBuilder('l')
            ->delete()
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->getQuery()
            ->execute();
    }

    /**
     * Obtenir les statistiques d'un produit dans les factures
     */
    public function getProductStats(int $produitId): array
    {
        $result = $this->createQueryBuilder('l')
            ->select('
                COUNT(l.id) as nb_lignes,
                SUM(l.quantite) as quantite_totale,
                SUM(l.montantTtc) as montant_total
            ')
            ->where('l.produitId = :produitId')
            ->setParameter('produitId', $produitId)
            ->getQuery()
            ->getSingleResult();

        return [
            'nb_lignes' => (int) $result['nb_lignes'],
            'quantite_totale' => (float) ($result['quantite_totale'] ?? 0),
            'montant_total' => (float) ($result['montant_total'] ?? 0)
        ];
    }

    /**
     * Obtenir la répartition des montants par taux de TVA pour une facture
     */
    public function getTvaBreakdown(int $factureId): array
    {
        $results = $this->createQueryBuilder('l')
            ->select('
                l.tauxTva,
                SUM(l.montantHt) as total_ht,
                SUM(l.montantTva) as total_tva,
                SUM(l.montantTtc) as total_ttc
            ')
            ->where('l.factureId = :factureId')
            ->setParameter('factureId', $factureId)
            ->groupBy('l.tauxTva')
            ->orderBy('l.tauxTva', 'ASC')
            ->getQuery()
            ->getResult();

        $breakdown = [];
        foreach ($results as $result) {
            $breakdown[] = [
                'taux_tva' => (float) $result['tauxTva'],
                'montant_ht' => (float) $result['total_ht'],
                'montant_tva' => (float) $result['total_tva'],
                'montant_ttc' => (float) $result['total_ttc']
            ];
        }

        return $breakdown;
    }

    /**
     * Dupliquer les lignes d'une facture vers une autre
     */
    public function duplicateToFacture(int $sourceFactureId, int $targetFactureId): void
    {
        $lignesSource = $this->findByFacture($sourceFactureId);

        foreach ($lignesSource as $ligneSource) {
            $ligneCopy = new LigneFacture();
            $ligneCopy->setFactureId($targetFactureId);
            $ligneCopy->setProduitId($ligneSource->getProduitId());
            $ligneCopy->setDescription($ligneSource->getDescription());
            $ligneCopy->setQuantite($ligneSource->getQuantite());
            $ligneCopy->setPrixUnitaireHt($ligneSource->getPrixUnitaireHt());
            $ligneCopy->setTauxTva($ligneSource->getTauxTva());
            $ligneCopy->setMontantHt($ligneSource->getMontantHt());
            $ligneCopy->setMontantTva($ligneSource->getMontantTva());
            $ligneCopy->setMontantTtc($ligneSource->getMontantTtc());

            $this->getEntityManager()->persist($ligneCopy);
        }

        $this->getEntityManager()->flush();
    }

    /**
     * Recalculer tous les montants des lignes d'une facture
     */
    public function recalculateMontants(int $factureId): void
    {
        $lignes = $this->findByFacture($factureId);

        foreach ($lignes as $ligne) {
            $ligne->calculateMontants();
        }

        $this->getEntityManager()->flush();
    }
}
