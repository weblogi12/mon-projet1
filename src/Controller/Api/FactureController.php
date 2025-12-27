<?php

namespace App\Controller\Api;

use App\Entity\Facture;
use App\Entity\LigneFacture;
use App\Repository\FactureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/factures')]
class FactureController extends AbstractController
{
    #[Route('/', name: 'facture_index', methods: ['GET'])]
    public function index(FactureRepository $factureRepository): JsonResponse
    {
        try {
            return $this->json([
                'success' => true,
                'data' => $factureRepository->findAll()
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Impossible de récupérer les factures',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/{id}', name: 'facture_show', methods: ['GET'])]
    public function show(Facture $facture): JsonResponse
    {
        return $this->json($facture);
    }

    #[Route('/', name: 'facture_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            $facture = new Facture();
            $facture->setNumeroFacture($data['numero_facture'] ?? ('FAC-' . date('Ymd') . '-' . rand(100,999)));
            $facture->setClientId($data['client_id'] ?? 0);
            $facture->setUtilisateurId($data['utilisateur_id'] ?? 0);
            $facture->setDateFacture(new \DateTime($data['date_facture'] ?? 'now'));
            $facture->setDateEcheance(new \DateTime($data['date_echeance'] ?? '+30 days'));
            $facture->setSousTotal($data['sous_total'] ?? 0);
            $facture->setMontantTva($data['montant_tva'] ?? 0);
            $facture->setMontantTotal($data['montant_total'] ?? 0);

            // paiement initial
            $montantPaye = $data['montant_paye'] ?? 0;
            $facture->setMontantPaye($montantPaye);
            $facture->setMontantRestant(($data['montant_total'] ?? 0) - $montantPaye);

            // statut et informations complémentaires
            $facture->setStatut($data['statut'] ?? 'brouillon');

            // stocker les lignes relationnelles si fournies
            $facture->setCreatedAt(new \DateTime());
            $em->persist($facture);

            $lignes = $data['lignes'] ?? [];
            if (is_array($lignes) && count($lignes) > 0) {
                foreach ($lignes as $l) {
                    $ligne = new LigneFacture();
                    $ligne->setFacture($facture);
                    if (isset($l['product_id'])) $ligne->setProduitId((int)$l['product_id']);
                    // description fallback
                    $desc = $l['nom'] ?? $l['description'] ?? ($l['reference'] ?? '');
                    $ligne->setDescription(substr((string)$desc, 0, 500));

                    $qty = isset($l['quantite']) ? (float)$l['quantite'] : (float)($l['qty'] ?? 1);
                    $prix = isset($l['prix_unitaire']) ? (float)$l['prix_unitaire'] : (float)($l['prix_unitaire_ht'] ?? ($l['prix'] ?? 0));
                    $taux = isset($l['taux_tva']) ? (float)$l['taux_tva'] : (float)($data['tva_rate'] ?? 0);

                    $ligne->setQuantite(number_format($qty, 3, '.', ''));
                    $ligne->setPrixUnitaireHt(number_format($prix, 2, '.', ''));
                    $ligne->setTauxTva(number_format($taux, 2, '.', ''));

                    $montantHt = $qty * $prix;
                    $montantTva = $montantHt * ($taux / 100);
                    $montantTtc = $montantHt + $montantTva;

                    $ligne->setMontantHt(number_format($montantHt, 2, '.', ''));
                    $ligne->setMontantTva(number_format($montantTva, 2, '.', ''));
                    $ligne->setMontantTtc(number_format($montantTtc, 2, '.', ''));

                    $em->persist($ligne);
                }
            } else {
                // fallback: store lines in notes as JSON for backward compatibility
                $meta = [
                    'lignes' => $data['lignes'] ?? [],
                    'mode_paiement' => $data['mode_paiement'] ?? null,
                ];
                if (method_exists($facture, 'setNotes')) {
                    $facture->setNotes(json_encode($meta, JSON_UNESCAPED_UNICODE));
                }
            }

            $em->flush();

            return $this->json([
                'success' => true,
                'data' => [
                    'id' => $facture->getId(),
                    'numero_facture' => $facture->getNumeroFacture()
                ]
            ], 201);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la création de la facture',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/{id}/payer', name: 'facture_payer', methods: ['PUT','POST'])]
    public function payer(Facture $facture, Request $request, EntityManagerInterface $em): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $montant = (float) ($data['montant'] ?? 0);

            $facture->setMontantPaye($facture->getMontantPaye() + $montant);
            $facture->setMontantRestant($facture->getMontantTotal() - $facture->getMontantPaye());

            if ($facture->getMontantRestant() <= 0) {
                $facture->setStatut('payee');
            }

            $em->flush();

            return $this->json(['success' => true, 'message' => 'Paiement enregistré']);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de l\'enregistrement du paiement',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}
