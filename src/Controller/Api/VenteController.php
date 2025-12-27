<?php

namespace App\Controller\Api;

use App\Entity\Vente;
use App\Repository\VenteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Entity\LigneVente;
use App\Repository\LigneVenteRepository;

#[Route('/ventes')]
class VenteController extends AbstractController
{
    #[Route('/', name: 'api_vente_index', methods: ['GET'])]
    public function index(VenteRepository $repository, Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);

        $ventes = $repository->findAllPaginated($page, $limit);

        $data = [];
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data),
            'page' => $page,
            'limit' => $limit
        ]);
    }

    #[Route('/{id}', name: 'api_vente_show', methods: ['GET'])]
    public function show(Vente $vente): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->serializeVente($vente)
        ]);
    }

    #[Route('/', name: 'api_vente_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        VenteRepository $venteRepository,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $vente = new Vente();

        // Générer un numéro de ticket si non fourni
        if (empty($data['numero_ticket'])) {
            $data['numero_ticket'] = $venteRepository->generateNumeroTicket();
        }

        $vente->setNumeroTicket($data['numero_ticket']);
        $vente->setClientId($data['client_id'] ?? null);
        $vente->setUtilisateurId($data['utilisateur_id'] ?? null);
        $vente->setSessionCaisseId($data['session_caisse_id'] ?? null);
        $vente->setTypeVente($data['type_vente'] ?? 'comptoir');
        $vente->setStatut($data['statut'] ?? 'en_cours');

        // Montants
        $sousTotal = (float) ($data['sous_total'] ?? 0);
        $tauxTva = (float) ($data['taux_tva'] ?? 20);
        $vente->calculateMontants($sousTotal, $tauxTva);

        $vente->setModePaiement($data['mode_paiement'] ?? 'especes');
        $vente->setInfosPaiement($data['infos_paiement'] ?? null);
        $vente->setNotes($data['notes'] ?? null);

        // Date de vente
        if (!empty($data['date_vente'])) {
            $vente->setDateVente(new \DateTime($data['date_vente']));
        }

        // Validation
        $errors = $validator->validate($vente);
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

        $em->persist($vente);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Vente créée avec succès',
            'data' => $this->serializeVente($vente)
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_vente_update', methods: ['PUT', 'PATCH'])]
    public function update(
        Vente $vente,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['client_id'])) {
            $vente->setClientId($data['client_id']);
        }
        if (isset($data['type_vente'])) {
            $vente->setTypeVente($data['type_vente']);
        }
        if (isset($data['statut'])) {
            $vente->setStatut($data['statut']);
        }
        if (isset($data['mode_paiement'])) {
            $vente->setModePaiement($data['mode_paiement']);
        }
        if (isset($data['infos_paiement'])) {
            $vente->setInfosPaiement($data['infos_paiement']);
        }
        if (isset($data['notes'])) {
            $vente->setNotes($data['notes']);
        }

        $vente->setUpdatedAt(new \DateTimeImmutable());

        // Validation
        $errors = $validator->validate($vente);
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
            'message' => 'Vente mise à jour avec succès',
            'data' => $this->serializeVente($vente)
        ]);
    }

    #[Route('/{id}/payer', name: 'api_vente_payer', methods: ['POST'])]
    public function payer(
        Vente $vente,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $montantPaye = (float) ($data['montant_paye'] ?? 0);

        if ($montantPaye <= 0) {
            return $this->json([
                'success' => false,
                'message' => 'Le montant payé doit être supérieur à 0'
            ], Response::HTTP_BAD_REQUEST);
        }

        $vente->setMontantPaye(number_format($montantPaye, 2, '.', ''));
        $vente->calculateMonnaieRendue();

        if ($vente->isPayeComplet()) {
            $vente->valider();
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Paiement enregistré avec succès',
            'data' => $this->serializeVente($vente)
        ]);
    }

    #[Route('/{id}/valider', name: 'api_vente_valider', methods: ['POST'])]
    public function valider(Vente $vente, EntityManagerInterface $em): JsonResponse
    {
        if (!$vente->isPayeComplet()) {
            return $this->json([
                'success' => false,
                'message' => 'La vente n\'est pas payée intégralement',
                'montant_restant' => $vente->getMontantRestant()
            ], Response::HTTP_BAD_REQUEST);
        }

        $vente->valider();
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Vente validée avec succès',
            'data' => $this->serializeVente($vente)
        ]);
    }

    #[Route('/{id}/annuler', name: 'api_vente_annuler', methods: ['POST'])]
    public function annuler(Vente $vente, EntityManagerInterface $em): JsonResponse
    {
        $vente->annuler();
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Vente annulée avec succès',
            'data' => $this->serializeVente($vente)
        ]);
    }

    #[Route('/search', name: 'api_vente_search', methods: ['GET'])]
    public function search(Request $request, VenteRepository $repository): JsonResponse
    {
        $term = $request->query->get('q', '');

        if (empty($term)) {
            return $this->json([
                'success' => false,
                'message' => 'Terme de recherche requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        $ventes = $repository->search($term);

        $data = [];
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/stats', name: 'api_vente_stats', methods: ['GET'])]
    public function stats(VenteRepository $repository): JsonResponse
    {
        $stats = $repository->getStatisticsGlobales();

        return $this->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    #[Route('/jour', name: 'api_vente_jour', methods: ['GET'])]
    public function ventesJour(VenteRepository $repository): JsonResponse
    {
        $ventes = $repository->findVentesJour();

        $data = [];
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data),
            'ca_jour' => $repository->calculateCAJour()
        ]);
    }

    #[Route('/client/{clientId}', name: 'api_vente_by_client', methods: ['GET'])]
    public function byClient(int $clientId, VenteRepository $repository): JsonResponse
    {
        $ventes = $repository->findByClient($clientId);

        $data = [];
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/periode', name: 'api_vente_periode', methods: ['GET'])]
    public function byPeriode(Request $request, VenteRepository $repository): JsonResponse
    {
        $dateDebut = $request->query->get('date_debut');
        $dateFin = $request->query->get('date_fin');

        if (empty($dateDebut) || empty($dateFin)) {
            return $this->json([
                'success' => false,
                'message' => 'Les dates de début et de fin sont requises'
            ], Response::HTTP_BAD_REQUEST);
        }

        $ventes = $repository->findByDateRange(
            new \DateTime($dateDebut),
            new \DateTime($dateFin)
        );

        $data = [];
        $totalCA = 0;
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
            if ($vente->getStatut() === 'validee') {
                $totalCA += (float) $vente->getMontantTotal();
            }
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data),
            'ca_periode' => $totalCA
        ]);
    }

    private function serializeVente(Vente $vente): array
    {
        return [
            'id' => $vente->getId(),
            'numero_ticket' => $vente->getNumeroTicket(),
            'session_caisse_id' => $vente->getSessionCaisseId(),
            'client_id' => $vente->getClientId(),
            'utilisateur_id' => $vente->getUtilisateurId(),
            'type_vente' => $vente->getTypeVente(),
            'statut' => $vente->getStatut(),
            'sous_total' => (float) $vente->getSousTotal(),
            'montant_tva' => (float) $vente->getMontantTva(),
            'montant_total' => (float) $vente->getMontantTotal(),
            'montant_paye' => (float) $vente->getMontantPaye(),
            'monnaie_rendue' => (float) $vente->getMonnaieRendue(),
            'montant_restant' => $vente->getMontantRestant(),
            'mode_paiement' => $vente->getModePaiement(),
            'infos_paiement' => $vente->getInfosPaiement(),
            'date_vente' => $vente->getDateVente()->format('Y-m-d H:i:s'),
            'notes' => $vente->getNotes(),
            'is_paye_complet' => $vente->isPayeComplet(),
            'is_validee' => $vente->isValidee(),
            'is_annulee' => $vente->isAnnulee(),
            'is_en_cours' => $vente->isEnCours(),
            'created_at' => $vente->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at' => $vente->getUpdatedAt() ? $vente->getUpdatedAt()->format('Y-m-d H:i:s') : null
        ];
    }
    #[Route('/interface/init', name: 'api_vente_interface_init', methods: ['GET'])]
public function getInterfaceInit(VenteRepository $repository): JsonResponse
{
    try {
        // Récupérer les données nécessaires pour l'interface
        $stats = $repository->getStatisticsGlobales();
        $recentVentes = $repository->findRecentVentes(10);

        // Actions disponibles (statiques pour l'instant)
        $actions = [
            [
                'id' => 'pos',
                'title' => 'Caisse (POS)',
                'icon' => 'cash-register',
                'description' => 'Interface de point de vente pour les ventes rapides',
                'badge' => 'Rapide',
                'badge_type' => 'info',
                'path' => '/pos',
                'color' => 'primary'
            ],
            [
                'id' => 'historique',
                'title' => 'Historique ventes',
                'icon' => 'history',
                'description' => 'Consulter toutes les ventes passées',
                'badge' => 'Archive',
                'badge_type' => 'success',
                'path' => '/ventes/historique',
                'color' => 'success'
            ],
            [
                'id' => 'caisse',
                'title' => 'Gestion de caisse',
                'icon' => 'wallet',
                'description' => 'Gérer les sessions de caisse et les fonds',
                'badge' => 'Fonds',
                'badge_type' => 'warning',
                'path' => '/caisse',
                'color' => 'warning'
            ],
            [
                'id' => 'retours',
                'title' => 'Retours & Avoirs',
                'icon' => 'undo',
                'description' => 'Gérer les retours et notes de crédit',
                'badge' => 'Retours',
                'badge_type' => 'danger',
                'path' => '/retours',
                'color' => 'danger'
            ],
            [
                'id' => 'factures',
                'title' => 'Factures',
                'icon' => 'file-invoice',
                'description' => 'Gérer les factures et avoirs',
                'badge' => 'Documents',
                'badge_type' => 'info',
                'path' => '/factures',
                'color' => 'info'
            ],
            [
                'id' => 'nouvelle',
                'title' => 'Nouvelle facture',
                'icon' => 'plus',
                'description' => 'Créer une nouvelle facture',
                'badge' => 'Nouveau',
                'badge_type' => 'primary',
                'path' => '/ventes/nouvelle',
                'color' => 'primary',
                'primary_action' => true
            ]
        ];

        // Préparer les ventes récentes
        $recentData = [];
        foreach ($recentVentes as $vente) {
            $recentData[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'ca_jour' => [
                        'valeur' => $stats['ca_jour'],
                        'formatted' => number_format($stats['ca_jour'], 2, ',', ' ') . ' FCFA'
                    ],
                    'ventes_jour' => $stats['ventes_jour'],
                    'ventes_en_cours' => $stats['par_statut']['en_cours'] ?? 0,
                    'panier_moyen' => [
                        'valeur' => $stats['panier_moyen'],
                        'formatted' => number_format($stats['panier_moyen'], 2, ',', ' ') . ' FCFA'
                    ]
                ],
                'actions' => $actions,
                'recent_sales' => $recentData
            ]
        ]);
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}

#[Route('/interface/stats', name: 'api_vente_interface_stats', methods: ['GET'])]
public function getInterfaceStats(VenteRepository $repository): JsonResponse
{
    try {
        $stats = $repository->getStatisticsGlobales();

        return $this->json([
            'success' => true,
            'data' => [
                'ca_jour' => [
                    'valeur' => $stats['ca_jour'],
                    'formatted' => number_format($stats['ca_jour'], 2, ',', ' ') . ' FCFA'
                ],
                'ventes_jour' => $stats['ventes_jour'],
                'ventes_en_cours' => $stats['par_statut']['en_cours'] ?? 0,
                'panier_moyen' => [
                    'valeur' => $stats['panier_moyen'],
                    'formatted' => number_format($stats['panier_moyen'], 2, ',', ' ') . ' FCFA'
                ]
            ]
        ]);
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}

#[Route('/interface/recent', name: 'api_vente_interface_recent', methods: ['GET'])]
public function getRecentForInterface(VenteRepository $repository): JsonResponse
{
    try {
        $ventes = $repository->findRecentVentes(10);

        $data = [];
        foreach ($ventes as $vente) {
            $data[] = $this->serializeVente($vente);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}

#[Route('/interface/actions', name: 'api_vente_interface_actions', methods: ['GET'])]
public function getInterfaceActions(): JsonResponse
{
    return $this->json([
        'success' => true,
        'data' => [
            'actions' => [
                [
                    'id' => 'pos',
                    'title' => 'Caisse (POS)',
                    'icon' => 'cash-register',
                    'description' => 'Interface de point de vente pour les ventes rapides',
                    'badge' => 'Rapide',
                    'badge_type' => 'info',
                    'path' => '/pos',
                    'color' => 'primary'
                ],
                [
                    'id' => 'historique',
                    'title' => 'Historique ventes',
                    'icon' => 'history',
                    'description' => 'Consulter toutes les ventes passées',
                    'badge' => 'Archive',
                    'badge_type' => 'success',
                    'path' => '/ventes/historique',
                    'color' => 'success'
                ],
                [
                    'id' => 'caisse',
                    'title' => 'Gestion de caisse',
                    'icon' => 'wallet',
                    'description' => 'Gérer les sessions de caisse et les fonds',
                    'badge' => 'Fonds',
                    'badge_type' => 'warning',
                    'path' => '/caisse',
                    'color' => 'warning'
                ],
                [
                    'id' => 'retours',
                    'title' => 'Retours & Avoirs',
                    'icon' => 'undo',
                    'description' => 'Gérer les retours et notes de crédit',
                    'badge' => 'Retours',
                    'badge_type' => 'danger',
                    'path' => '/retours',
                    'color' => 'danger'
                ],
                [
                    'id' => 'factures',
                    'title' => 'Factures',
                    'icon' => 'file-invoice',
                    'description' => 'Gérer les factures et avoirs',
                    'badge' => 'Documents',
                    'badge_type' => 'info',
                    'path' => '/factures',
                    'color' => 'info'
                ],
                [
                    'id' => 'nouvelle',
                    'title' => 'Nouvelle facture',
                    'icon' => 'plus',
                    'description' => 'Créer une nouvelle facture',
                    'badge' => 'Nouveau',
                    'badge_type' => 'primary',
                    'path' => '/ventes/nouvelle',
                    'color' => 'primary',
                    'primary_action' => true
                ]
            ]
        ]
    ]);
}

    // ============ LIGNES DE VENTE ============

    #[Route('/{venteId}/lignes', name: 'api_vente_lignes_index', methods: ['GET'])]
    public function getLignesVente(int $venteId, LigneVenteRepository $repository): JsonResponse
    {
        $lignes = $repository->findByVenteId($venteId);

        $data = [];
        foreach ($lignes as $ligne) {
            $data[] = $this->serializeLigneVente($ligne);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/{venteId}/lignes', name: 'api_vente_lignes_create', methods: ['POST'])]
    public function createLigneVente(
        int $venteId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $vente = $em->getRepository(Vente::class)->find($venteId);
        if (!$vente) {
            return $this->json([
                'success' => false,
                'message' => 'Vente non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        $ligne = new LigneVente();
        $ligne->setVente($vente);
        $ligne->setProduitId($data['produit_id'] ?? 0);
        $ligne->setQuantite((string) ($data['quantite'] ?? 1));
        $ligne->setPrixUnitaireHt((string) ($data['prix_unitaire_ht'] ?? 0));
        $ligne->setTauxTva((string) ($data['taux_tva'] ?? 20));
        $ligne->setRemisePourcent((string) ($data['remise_pourcent'] ?? 0));
        $ligne->setRemiseMontant((string) ($data['remise_montant'] ?? 0));
        $ligne->calculateMontants();

        $errors = $validator->validate($ligne);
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

        $em->persist($ligne);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Ligne de vente créée',
            'data' => $this->serializeLigneVente($ligne)
        ], Response::HTTP_CREATED);
    }

    #[Route('/{venteId}/lignes/{ligneId}', name: 'api_vente_lignes_update', methods: ['PUT', 'PATCH'])]
    public function updateLigneVente(
        int $venteId,
        int $ligneId,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $ligne = $em->getRepository(LigneVente::class)->find($ligneId);
        if (!$ligne || $ligne->getVenteId() !== $venteId) {
            return $this->json([
                'success' => false,
                'message' => 'Ligne de vente non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['quantite'])) {
            $ligne->setQuantite((string) $data['quantite']);
        }
        if (isset($data['remise_pourcent'])) {
            $ligne->setRemisePourcent((string) $data['remise_pourcent']);
        }
        if (isset($data['remise_montant'])) {
            $ligne->setRemiseMontant((string) $data['remise_montant']);
        }

        $ligne->calculateMontants();
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Ligne de vente mise à jour',
            'data' => $this->serializeLigneVente($ligne)
        ]);
    }

    #[Route('/{venteId}/lignes/{ligneId}', name: 'api_vente_lignes_delete', methods: ['DELETE'])]
    public function deleteLigneVente(
        int $venteId,
        int $ligneId,
        EntityManagerInterface $em
    ): JsonResponse {
        $ligne = $em->getRepository(LigneVente::class)->find($ligneId);
        if (!$ligne || $ligne->getVenteId() !== $venteId) {
            return $this->json([
                'success' => false,
                'message' => 'Ligne de vente non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $em->remove($ligne);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Ligne de vente supprimée'
        ]);
    }

    // ============ ACTIONS VENTE ============

    #[Route('/{id}/print', name: 'api_vente_print', methods: ['GET'])]
    public function printVente(Vente $vente): JsonResponse
    {
        return $this->json([
            'success' => true,
            'message' => 'Vente prête à imprimer',
            'data' => $this->serializeVente($vente),
            'print_url' => '/print/vente/' . $vente->getId()
        ]);
    }

    #[Route('/{id}/duplicate', name: 'api_vente_duplicate', methods: ['POST'])]
    public function duplicateVente(
        Vente $vente,
        EntityManagerInterface $em,
        VenteRepository $venteRepository
    ): JsonResponse {
        $newVente = new Vente();
        $newVente->setNumeroTicket($venteRepository->generateNumeroTicket());
        $newVente->setClientId($vente->getClientId());
        $newVente->setTypeVente($vente->getTypeVente());
        $newVente->setModePaiement($vente->getModePaiement());
        $newVente->setStatut('en_cours');

        // Dupliquer les lignes
        foreach ($vente->getLignes() as $ligne) {
            $newLigne = new LigneVente();
            $newLigne->setVente($newVente);
            $newLigne->setProduitId($ligne->getProduitId());
            $newLigne->setQuantite($ligne->getQuantite());
            $newLigne->setPrixUnitaireHt($ligne->getPrixUnitaireHt());
            $newLigne->setTauxTva($ligne->getTauxTva());
            $newLigne->calculateMontants();
            $newVente->addLigne($newLigne);
        }

        $em->persist($newVente);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Vente dupliquée',
            'data' => $this->serializeVente($newVente)
        ], Response::HTTP_CREATED);
    }

    private function serializeLigneVente(LigneVente $ligne): array
    {
        return [
            'id' => $ligne->getId(),
            'vente_id' => $ligne->getVenteId(),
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
}
