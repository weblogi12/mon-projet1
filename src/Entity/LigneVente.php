<?php
namespace App\Entity;

use App\Repository\LigneVenteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LigneVenteRepository::class)]
#[ORM\Table(name: 'lignes_vente')]
#[ORM\Index(columns: ['vente_id'], name: 'idx_vente')]
#[ORM\Index(columns: ['produit_id'], name: 'idx_produit')]
class LigneVente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Vente::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(name: 'vente_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private ?Vente $vente = null;

    #[ORM\Column(name: 'vente_id', nullable: true)]
    private ?int $venteId = null;

    #[ORM\Column]
    private ?int $produitId = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 3)]
    private ?string $quantite = '1.000';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $prixUnitaireHt = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $prixUnitaireTtc = '0.00';

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private ?string $tauxTva = '20.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $montantHt = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $montantTva = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $montantTtc = '0.00';

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $remisePourcent = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $remiseMontant = '0.00';

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Getters et Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVente(): ?Vente
    {
        return $this->vente;
    }

    public function setVente(?Vente $vente): static
    {
        $this->vente = $vente;
        // Sync venteId for compatibility
        $this->venteId = $vente?->getId();
        return $this;
    }

    public function getVenteId(): ?int
    {
        return $this->venteId;
    }

    public function setVenteId(int $venteId): static
    {
        $this->venteId = $venteId;
        return $this;
    }

    public function getProduitId(): ?int
    {
        return $this->produitId;
    }

    public function setProduitId(int $produitId): static
    {
        $this->produitId = $produitId;
        return $this;
    }

    public function getQuantite(): ?string
    {
        return $this->quantite;
    }

    public function setQuantite(string $quantite): static
    {
        $this->quantite = $quantite;
        return $this;
    }

    public function getPrixUnitaireHt(): ?string
    {
        return $this->prixUnitaireHt;
    }

    public function setPrixUnitaireHt(string $prixUnitaireHt): static
    {
        $this->prixUnitaireHt = $prixUnitaireHt;
        return $this;
    }

    public function getPrixUnitaireTtc(): ?string
    {
        return $this->prixUnitaireTtc;
    }

    public function setPrixUnitaireTtc(string $prixUnitaireTtc): static
    {
        $this->prixUnitaireTtc = $prixUnitaireTtc;
        return $this;
    }

    public function getTauxTva(): ?string
    {
        return $this->tauxTva;
    }

    public function setTauxTva(string $tauxTva): static
    {
        $this->tauxTva = $tauxTva;
        return $this;
    }

    public function getMontantHt(): ?string
    {
        return $this->montantHt;
    }

    public function setMontantHt(string $montantHt): static
    {
        $this->montantHt = $montantHt;
        return $this;
    }

    public function getMontantTva(): ?string
    {
        return $this->montantTva;
    }

    public function setMontantTva(string $montantTva): static
    {
        $this->montantTva = $montantTva;
        return $this;
    }

    public function getMontantTtc(): ?string
    {
        return $this->montantTtc;
    }

    public function setMontantTtc(string $montantTtc): static
    {
        $this->montantTtc = $montantTtc;
        return $this;
    }

    public function getRemisePourcent(): ?string
    {
        return $this->remisePourcent;
    }

    public function setRemisePourcent(?string $remisePourcent): static
    {
        $this->remisePourcent = $remisePourcent;
        return $this;
    }

    public function getRemiseMontant(): ?string
    {
        return $this->remiseMontant;
    }

    public function setRemiseMontant(?string $remiseMontant): static
    {
        $this->remiseMontant = $remiseMontant;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    // Méthodes utilitaires

    /**
     * Calculer les montants HT, TVA et TTC
     */
    public function calculateMontants(): void
    {
        $quantite = (float) $this->quantite;
        $prixHt = (float) $this->prixUnitaireHt;
        $tauxTva = (float) $this->tauxTva;

        // Calculer le montant HT avant remise
        $montantHtAvantRemise = $quantite * $prixHt;

        // Appliquer la remise
        $remisePourcent = (float) $this->remisePourcent;
        $remiseMontant = (float) $this->remiseMontant;

        if ($remisePourcent > 0) {
            $remiseMontant = $montantHtAvantRemise * ($remisePourcent / 100);
        }

        $montantHtFinal = $montantHtAvantRemise - $remiseMontant;

        // Calculer la TVA
        $montantTva = $montantHtFinal * ($tauxTva / 100);

        // TTC
        $montantTtc = $montantHtFinal + $montantTva;

        // Mettre à jour les propriétés
        $this->montantHt = number_format($montantHtFinal, 2, '.', '');
        $this->montantTva = number_format($montantTva, 2, '.', '');
        $this->montantTtc = number_format($montantTtc, 2, '.', '');
        $this->remiseMontant = number_format($remiseMontant, 2, '.', '');
        $this->prixUnitaireTtc = number_format($prixHt * (1 + ($tauxTva / 100)), 2, '.', '');
    }

    /**
     * Obtenir le montant de la remise totale
     */
    public function getRemiseTotale(): float
    {
        $remisePourcent = (float) $this->remisePourcent;
        $remiseMontant = (float) $this->remiseMontant;

        if ($remisePourcent > 0) {
            $montantHtAvantRemise = (float) $this->quantite * (float) $this->prixUnitaireHt;
            return $montantHtAvantRemise * ($remisePourcent / 100);
        }

        return $remiseMontant;
    }

    /**
     * Calculer le prix unitaire HT après remise
     */
    public function getPrixUnitaireHtApresRemise(): float
    {
        $prixHt = (float) $this->prixUnitaireHt;
        $remisePourcent = (float) $this->remisePourcent;

        if ($remisePourcent > 0) {
            return $prixHt * (1 - ($remisePourcent / 100));
        }

        return $prixHt;
    }

    /**
     * Mettre à jour à partir d'un produit
     */
    public function initFromProduit(float $prixHt, float $tauxTva = 20.0): void
    {
        $this->prixUnitaireHt = number_format($prixHt, 2, '.', '');
        $this->tauxTva = number_format($tauxTva, 2, '.', '');
        $this->calculateMontants();
    }

    /**
     * Augmenter la quantité
     */
    public function increaseQuantity(float $amount = 1): void
    {
        $current = (float) $this->quantite;
        $this->quantite = number_format($current + $amount, 3, '.', '');
        $this->calculateMontants();
    }

    /**
     * Diminuer la quantité
     */
    public function decreaseQuantity(float $amount = 1): void
    {
        $current = (float) $this->quantite;
        $newQuantity = max(0, $current - $amount);
        $this->quantite = number_format($newQuantity, 3, '.', '');
        $this->calculateMontants();
    }
}
