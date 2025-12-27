<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/products')]
class ProductController extends AbstractController
{
    // IMPORTANT: Les routes spécifiques DOIVENT être avant les routes avec paramètres {id}

    #[Route('/search', name: 'api_product_search', methods: ['GET'])]
    public function search(Request $request, ProductRepository $repository): JsonResponse
    {
        $term = $request->query->get('q', '');

        if (empty($term)) {
            return $this->json([
                'success' => false,
                'message' => 'Terme de recherche requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        $products = $repository->search($term);

        $data = [];
        foreach ($products as $product) {
            $data[] = $this->serializeProduct($product);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/stats', name: 'api_product_stats', methods: ['GET'])]
    public function stats(ProductRepository $repository): JsonResponse
    {
        $stats = $repository->getStatisticsGlobales();

        return $this->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    #[Route('/stock/alerte', name: 'api_product_stock_alerte', methods: ['GET'])]
    public function stockAlerte(ProductRepository $repository): JsonResponse
    {
        $products = $repository->findStockAlerte();

        $data = [];
        foreach ($products as $product) {
            $data[] = $this->serializeProduct($product);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/stock/rupture', name: 'api_product_stock_rupture', methods: ['GET'])]
    public function ruptureStock(ProductRepository $repository): JsonResponse
    {
        $products = $repository->findRuptureStock();

        $data = [];
        foreach ($products as $product) {
            $data[] = $this->serializeProduct($product);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('', name: 'api_product_index', methods: ['GET'])]
    public function index(ProductRepository $repository, Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $activeOnly = $request->query->getBoolean('active_only', true);

        $products = $repository->findAllPaginated($page, $limit, $activeOnly);

        $data = [];
        foreach ($products as $product) {
            $data[] = $this->serializeProduct($product);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data),
            'page' => $page,
            'limit' => $limit
        ]);
    }

    #[Route('/{id}', name: 'api_product_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Product $product): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->serializeProduct($product)
        ]);
    }

    #[Route('', name: 'api_product_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ProductRepository $productRepository,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $product = new Product();

        // Générer une référence si non fournie
        if (empty($data['reference'])) {
            $data['reference'] = $productRepository->generateReference();
        }

        $product->setReference($data['reference'] ?? '');
        $product->setNom($data['nom'] ?? '');
        $product->setDescription($data['description'] ?? null);
        $product->setDescriptionCourte($data['description_courte'] ?? null);
        $product->setPrixHt($data['prix_ht'] ?? '0');
        $product->setTauxTva($data['taux_tva'] ?? '20.00');

        // Calculer automatiquement le prix TTC
        $product->calculatePrixTtc();

        $product->setCategorieId($data['categorie_id'] ?? null);
        $product->setImageUrl($data['image_url'] ?? null);
        $product->setStockDisponible($data['stock_disponible'] ?? 0);
        $product->setStockAlerte($data['stock_alerte'] ?? 5);
        $product->setUniteVente($data['unite_vente'] ?? 'unité');
        $product->setEstActif($data['est_actif'] ?? true);

        // Validation
        $errors = $validator->validate($product);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }

            return $this->json([
                'success' => false,
                'errors' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($product);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Produit créé avec succès',
            'data' => $this->serializeProduct($product)
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_product_update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(
        Product $product,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['nom'])) {
            $product->setNom($data['nom']);
        }
        if (isset($data['description'])) {
            $product->setDescription($data['description']);
        }
        if (isset($data['description_courte'])) {
            $product->setDescriptionCourte($data['description_courte']);
        }
        if (isset($data['prix_ht'])) {
            $product->setPrixHt($data['prix_ht']);
            $product->calculatePrixTtc();
        }
        if (isset($data['taux_tva'])) {
            $product->setTauxTva($data['taux_tva']);
            $product->calculatePrixTtc();
        }
        if (isset($data['categorie_id'])) {
            $product->setCategorieId($data['categorie_id']);
        }
        if (isset($data['image_url'])) {
            $product->setImageUrl($data['image_url']);
        }
        if (isset($data['stock_disponible'])) {
            $product->setStockDisponible($data['stock_disponible']);
        }
        if (isset($data['stock_alerte'])) {
            $product->setStockAlerte($data['stock_alerte']);
        }
        if (isset($data['unite_vente'])) {
            $product->setUniteVente($data['unite_vente']);
        }
        if (isset($data['est_actif'])) {
            $product->setEstActif($data['est_actif']);
        }

        $product->setUpdatedAt(new \DateTimeImmutable());

        // Validation
        $errors = $validator->validate($product);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }

            return $this->json([
                'success' => false,
                'errors' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Produit mis à jour avec succès',
            'data' => $this->serializeProduct($product)
        ]);
    }

    #[Route('/{id}', name: 'api_product_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Product $product, EntityManagerInterface $em): JsonResponse
    {
        // Soft delete : désactiver plutôt que supprimer
        $product->setEstActif(false);
        $product->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Produit désactivé avec succès'
        ]);
    }

    #[Route('/{id}/stock/add', name: 'api_product_add_stock', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addStock(
        Product $product,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $quantite = $data['quantite'] ?? 0;

        if ($quantite <= 0) {
            return $this->json([
                'success' => false,
                'message' => 'La quantité doit être supérieure à 0'
            ], Response::HTTP_BAD_REQUEST);
        }

        $product->ajouterStock($quantite);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => "Stock ajouté avec succès (+{$quantite})",
            'data' => $this->serializeProduct($product)
        ]);
    }

    #[Route('/{id}/stock/remove', name: 'api_product_remove_stock', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function removeStock(
        Product $product,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $quantite = $data['quantite'] ?? 0;

        if ($quantite <= 0) {
            return $this->json([
                'success' => false,
                'message' => 'La quantité doit être supérieure à 0'
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($product->getStockDisponible() < $quantite) {
            return $this->json([
                'success' => false,
                'message' => 'Stock insuffisant'
            ], Response::HTTP_BAD_REQUEST);
        }

        $product->retirerStock($quantite);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => "Stock retiré avec succès (-{$quantite})",
            'data' => $this->serializeProduct($product)
        ]);
    }

    private function serializeProduct(Product $product): array
    {
        return [
            'id' => $product->getId(),
            'reference' => $product->getReference(),
            'nom' => $product->getNom(),
            'description' => $product->getDescription(),
            'description_courte' => $product->getDescriptionCourte(),
            'prix_ht' => (float) $product->getPrixHt(),
            'prix_ttc' => (float) $product->getPrixTtc(),
            'taux_tva' => (float) $product->getTauxTva(),
            'categorie_id' => $product->getCategorieId(),
            'image_url' => $product->getImageUrl(),
            'stock_disponible' => $product->getStockDisponible(),
            'stock_alerte' => $product->getStockAlerte(),
            'unite_vente' => $product->getUniteVente(),
            'est_actif' => $product->isEstActif(),
            'is_stock_alerte' => $product->isStockAlerte(),
            'is_rupture_stock' => $product->isRuptureStock(),
            'created_at' => $product->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at' => $product->getUpdatedAt() ? $product->getUpdatedAt()->format('Y-m-d H:i:s') : null
        ];
    }
}
