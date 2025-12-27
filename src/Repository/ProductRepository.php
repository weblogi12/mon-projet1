<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Trouver les produits récents
     */
    public function findRecentProducts(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver un produit par référence
     */
    public function findByReference(string $reference): ?Product
    {
        return $this->createQueryBuilder('p')
            ->where('p.reference = :reference')
            ->setParameter('reference', $reference)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Générer une nouvelle référence produit
     */
    public function generateReference(): string
    {
        $year = date('Y');
        $month = date('m');

        $count = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.createdAt >= :debutMois')
            ->setParameter('debutMois', new \DateTime('first day of this month'))
            ->getQuery()
            ->getSingleScalarResult();

        $numero = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        return "PROD{$year}{$month}-{$numero}";
    }

    /**
     * Compter le nombre total de produits
     */
    public function countTotal(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compter les produits actifs
     */
    public function countActifs(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.estActif = :actif')
            ->setParameter('actif', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouver les produits en alerte de stock
     */
    public function findStockAlerte(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.stockDisponible <= p.stockAlerte')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.stockDisponible', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les produits en alerte de stock
     */
    public function countStockAlerte(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.stockDisponible <= p.stockAlerte')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouver les produits en rupture de stock
     */
    public function findRuptureStock(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.stockDisponible = 0')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les produits en rupture de stock
     */
    public function countRuptureStock(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.stockDisponible = 0')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouver les produits par catégorie
     */
    public function findByCategorie(int $categorieId): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.categorieId = :categorieId')
            ->andWhere('p.estActif = :actif')
            ->setParameter('categorieId', $categorieId)
            ->setParameter('actif', true)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les produits par catégorie
     */
    public function countByCategorie(): array
    {
        $results = $this->createQueryBuilder('p')
            ->select('p.categorieId as categorie, COUNT(p.id) as count')
            ->where('p.estActif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.categorieId')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach ($results as $result) {
            $categorie = $result['categorie'] ?: 'Sans catégorie';
            $stats[$categorie] = $result['count'];
        }

        return $stats;
    }

    /**
     * Rechercher des produits par nom, description ou référence
     */
    public function search(string $term): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.nom LIKE :term')
            ->orWhere('p.description LIKE :term')
            ->orWhere('p.reference LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver tous les produits avec pagination
     */
    public function findAllPaginated(int $page = 1, int $limit = 20, bool $activeOnly = true): array
    {
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('p');

        if ($activeOnly) {
            $qb->where('p.estActif = :actif')
               ->setParameter('actif', true);
        }

        return $qb->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calculer la valeur totale du stock
     */
    public function calculateValeurStock(): float
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.stockDisponible * p.prixHt) as valeur')
            ->where('p.estActif = :actif')
            ->setParameter('actif', true)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Trouver les produits les plus vendus (nécessite une table de ventes)
     * Cette méthode sera à adapter selon votre table de ventes
     */
    public function findTopVentes(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.stockDisponible', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques globales des produits
     */
    public function getStatisticsGlobales(): array
    {
        return [
            'total' => $this->countTotal(),
            'actifs' => $this->countActifs(),
            'alertes_stock' => $this->countStockAlerte(),
            'rupture_stock' => $this->countRuptureStock(),
            'valeur_stock' => $this->calculateValeurStock(),
            'par_categorie' => $this->countByCategorie(),
        ];
    }

    /**
     * Trouver les produits créés dans une période donnée
     */
    public function findByDateRange(\DateTime $dateDebut, \DateTime $dateFin): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.createdAt BETWEEN :dateDebut AND :dateFin')
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les produits par plage de prix
     */
    public function findByPriceRange(float $prixMin, float $prixMax): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.prixTtc BETWEEN :prixMin AND :prixMax')
            ->andWhere('p.estActif = :actif')
            ->setParameter('prixMin', $prixMin)
            ->setParameter('prixMax', $prixMax)
            ->setParameter('actif', true)
            ->orderBy('p.prixTtc', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Exporter les données produits
     */
    public function exportData(): array
    {
        $products = $this->findAll();
        $data = [];

        foreach ($products as $product) {
            $data[] = [
                'reference' => $product->getReference(),
                'nom' => $product->getNom(),
                'description' => $product->getDescription(),
                'prix_ht' => $product->getPrixHt(),
                'prix_ttc' => $product->getPrixTtc(),
                'taux_tva' => $product->getTauxTva(),
                'stock_disponible' => $product->getStockDisponible(),
                'stock_alerte' => $product->getStockAlerte(),
                'unite_vente' => $product->getUniteVente(),
                'est_actif' => $product->isEstActif() ? 'Oui' : 'Non',
                'created_at' => $product->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $data;
    }

    /**
     * Mettre à jour le stock de plusieurs produits
     */
    public function updateStockBatch(array $updates): void
    {
        foreach ($updates as $productId => $quantity) {
            $product = $this->find($productId);
            if ($product) {
                $product->setStockDisponible($quantity);
                $product->setUpdatedAt(new \DateTimeImmutable());
            }
        }

        $this->getEntityManager()->flush();
    }
}
