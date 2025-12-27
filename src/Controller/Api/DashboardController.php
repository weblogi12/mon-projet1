<?php

namespace App\Controller\Api;

use App\Repository\ClientRepository;
use App\Repository\ProductRepository;
use App\Repository\FactureRepository;
use App\Repository\VenteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/dashboard')]
class DashboardController extends AbstractController
{
    #[Route('/stats', name: 'api_dashboard_stats', methods: ['GET'])]
    public function getStats(
        ClientRepository $clientRepository,
        ProductRepository $productRepository,
        VenteRepository $venteRepository,
        FactureRepository $factureRepository
    ): JsonResponse
    {
        try {
            // ✅ Statistiques clients
            $nbClients = $clientRepository->countTotal();
            $statsClients = $clientRepository->countByType();
            $nouveauxClientsMois = $clientRepository->countNewThisMonth();

            // ✅ Statistiques produits
            $totalProduits = $productRepository->countTotal();
            $produitsStockAlerte = $productRepository->countStockAlerte();
            $valeurStock = $productRepository->calculateValeurStock();

            // ✅ Chiffre d'affaires depuis les ventes
            $caJour = $venteRepository->getChiffreAffairesDuJour() ?? 0;
            $caMois = $venteRepository->getChiffreAffairesDuMois() ?? 0;
            $caSemain = $venteRepository->getChiffreAffairesSemaine() ?? 0;

            // Fournisseurs : fallback
            $nbFournisseurs = 0;

        return $this->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'ca_jour' => [
                        'valeur' => $caJour,
                        'formatted' => number_format($caJour, 2, ',', ' ') . ' FCFA'
                    ],
                    'ca_mois' => [
                        'valeur' => $caMois,
                        'formatted' => number_format($caMois, 2, ',', ' ') . ' FCFA'
                    ],
                    'clients' => $nbClients,
                    'nouveaux_clients_mois' => $nouveauxClientsMois,
                    'clients_par_type' => $statsClients,
                    'fournisseurs' => $nbFournisseurs,
                    'produits_stock' => $totalProduits,
                    'valeur_stock' => [
                        'valeur' => $valeurStock,
                        'formatted' => number_format($valeurStock, 2, ',', ' ') . ' FCFA'
                    ],
                    'alertes_stock' => $produitsStockAlerte
                ],
                'user' => [
                    'nom' => 'Jean',
                    'role' => 'Administrateur'
                ]
            ]
        ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des statistiques',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/recent/clients', name: 'api_dashboard_recent_clients', methods: ['GET'])]
    public function getRecentClients(ClientRepository $clientRepository): JsonResponse
    {
        try {
            $clients = $clientRepository->findRecentClients(5);

            $data = [];
            foreach ($clients as $client) {
                $data[] = [
                    'id' => $client->getId(),
                    'reference' => $client->getReference(),
                    'nom' => $client->getNom(),
                    'prenom' => $client->getPrenom(),
                    'nom_complet' => $client->getNomComplet(),
                    'telephone' => $client->getTelephone(),
                    'ville' => $client->getVille(),
                    'type_client' => $client->getTypeClient(),
                    'created_at' => $client->getCreatedAt() ? $client->getCreatedAt()->format('Y-m-d H:i:s') : null
                ];
            }

            return $this->json([
                'success' => true,
                'data' => $data,
                'count' => count($data)
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des clients récents',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/stats/clients', name: 'api_dashboard_stats_clients', methods: ['GET'])]
    public function getClientStats(ClientRepository $clientRepository): JsonResponse
    {
        $clientStats = $clientRepository->countByType();
        $statsVille = $clientRepository->countByVille();
        $nouveauxClientsMois = $clientRepository->countNewThisMonth();
        $totalClients = $clientRepository->countTotal();

        return $this->json([
            'success' => true,
            'data' => [
                'clients_par_type' => $clientStats,
                'total_clients' => $totalClients,
                'clients_par_ville' => $statsVille,
                'nouveaux_clients_mois' => $nouveauxClientsMois
            ]
        ]);
    }

    #[Route('/charts/clients-type', name: 'api_dashboard_chart_clients_type', methods: ['GET'])]
    public function getChartClientsType(ClientRepository $clientRepository): JsonResponse
    {
        $stats = $clientRepository->countByType();

        return $this->json([
            'success' => true,
            'data' => [
                'labels' => ['Particulier', 'Professionnel', 'Entreprise'],
                'values' => [
                    $stats['particulier'] ?? 0,
                    $stats['professionnel'] ?? 0,
                    $stats['entreprise'] ?? 0
                ]
            ]
        ]);
    }

    #[Route('/products/stats', name: 'api_dashboard_products_stats', methods: ['GET'])]
    public function getProductStats(ProductRepository $productRepository): JsonResponse
    {
        try {
            $stats = $productRepository->getStatisticsGlobales();

            return $this->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des statistiques de produits',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/products/stock/alerte', name: 'api_dashboard_products_stock_alerte', methods: ['GET'])]
    public function getProductsStockAlerte(ProductRepository $productRepository): JsonResponse
    {
        try {
            $products = $productRepository->findStockAlerte();

            $data = [];
            foreach ($products as $product) {
                $data[] = [
                    'id' => $product->getId(),
                    'reference' => $product->getReference(),
                    'nom' => $product->getNom(),
                    'stock_disponible' => $product->getStockDisponible(),
                    'stock_alerte' => $product->getStockAlerte(),
                    'prix_ttc' => (float) $product->getPrixTtc(),
                    'unite_vente' => $product->getUniteVente(),
                    'is_stock_alerte' => $product->isStockAlerte(),
                    'is_rupture_stock' => $product->isRuptureStock(),
                ];
            }

            return $this->json([
                'success' => true,
                'data' => $data,
                'count' => count($data)
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des alertes de stock',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[route('factures/impayees', name: 'api_dashboard_factures_impayees', methods: ['GET'])]
    public function getFacturesImpayees(\App\Repository\FactureRepository $factureRepository): JsonResponse
    {
        try {
            $factures = $factureRepository->findFacturesImpayees();
            $data = [];
            foreach ($factures as $facture) {
                $data[] = [
                    'id' => $facture->getId(),
                    'numero_facture' => $facture->getNumeroFacture(),
                    'client_id' => $facture->getClientId(),
                    'date_facture' => $facture->getDateFacture()->format('Y-m-d'),
                    'date_echeance' => $facture->getDateEcheance()->format('Y-m-d'),
                    'montant_total' => (float) $facture->getMontantTotal(),
                    'montant_paye' => (float) $facture->getMontantPaye(),
                    'montant_restant' => (float) $facture->getMontantRestant(),
                    'statut' => $facture->getStatut(),
                ];
            }
            return $this->json([
                'success' => true,
                'data' => $data,
                'count' => count($data)
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des factures impayées',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    //toutes les factures
    #[route('/factures', name: 'api_dashboard_factures', methods: ['GET'])]
    public function getFactures(FactureRepository $factureRepository): JsonResponse
    {
        try {
            $factures = $factureRepository->findAll();
            $data = [];
            foreach ($factures as $facture) {
                $data[] = [
                    'id' => $facture->getId(),
                    'numero_facture' => $facture->getNumeroFacture(),
                    'client_id' => $facture->getClientId(),
                    'date_facture' => $facture->getDateFacture()->format('Y-m-d'),
                    'date_echeance' => $facture->getDateEcheance()->format('Y-m-d'),
                    'montant_total' => (float) $facture->getMontantTotal(),
                    'montant_paye' => (float) $facture->getMontantPaye(),
                    'montant_restant' => (float) $facture->getMontantRestant(),
                    'statut' => $facture->getStatut(),
                ];
            }
            return $this->json([
                'success' => true,
                'data' => $data,
                'count' => count($data)
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la récupération des factures',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    //etablir une facture
    #[route('/factures/create', name: 'api_dashboard_factures_create', methods: ['POST'])]
    public function createFacture(Request $request, \Doctrine\ORM\EntityManagerInterface $em): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $facture = new \App\Entity\Facture();
            $facture->setNumeroFacture($data['numero_facture']);
            $facture->setClientId($data['client_id']);
            $facture->setUtilisateurId($data['utilisateur_id']);
            $facture->setDateFacture(new \DateTime($data['date_facture']));
            $facture->setDateEcheance(new \DateTime($data['date_echeance']));
            $facture->setVenteId($data['vente_id'] ?? null);
            $facture->setSousTotal($data['sous_total']);
            $facture->setMontantTva($data['montant_tva']);
            $facture->setMontantTotal($data['montant_total']);
            $facture->setMontantRestant($data['montant_total']);
            $facture->setStatut('brouillon');
            $facture->setCreatedAt(new \DateTime());
            $em->persist($facture);
            $em->flush();
            return $this->json([
                'success' => true,
                'data' => [
                    'id' => $facture->getId(),
                    'numero_facture' => $facture->getNumeroFacture(),
                    'client_id' => $facture->getClientId(),
                    'utilisateur_id' => $facture->getUtilisateurId(),
                    'date_facture' => $facture->getDateFacture()->format('Y-m-d'),
                    'date_echeance' => $facture->getDateEcheance()->format('Y-m-d'),
                    'sous_total' => (float) $facture->getSousTotal(),
                    'montant_tva' => (float) $facture->getMontantTva(),
                    'montant_total' => (float) $facture->getMontantTotal(),
                    'montant_restant' => (float) $facture->getMontantRestant(),
                    'vente_id' => $facture->getVenteId(),
                    'statut' => $facture->getStatut()
                ]
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la création de la facture',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
