<?php

namespace App\Entity;

use App\Repository\LigneFactureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LigneFactureRepository::class)]
#[ORM\Table(name: 'lignes_facture')]
#[ORM\Index(columns: ['facture_id'], name: 'idx_facture')]
#[ORM\Index(columns: ['produit_id'], name: 'idx_produit')]
class LigneFacture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Facture::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(name: 'facture_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Facture $facture = null;

    #[ORM\Column(name: 'produit_id', nullable: true)]
    private ?int $produitId = null;

    #[ORM\Column(type: Types::STRING, length: 500)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private ?string $quantite = '1.000';

    #[ORM\Column(name: 'prix_unitaire_ht', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixUnitaireHt = '0.00';

    #[ORM\Column(name: 'taux_tva', type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $tauxTva = '20.00';

    #[ORM\Column(name: 'montant_ht', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantHt = '0.00';

    #[ORM\Column(name: 'montant_tva', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTva = '0.00';

    #[ORM\Column(name: 'montant_ttc', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTtc = '0.00';

    #[ORM\Column(name: 'created_at')]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->quantite = '1.000';
        $this->tauxTva = '20.00';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFacture(): ?Facture
    {
        return $this->facture;
    }

    public function setFacture(Facture $facture): static
    {
        $this->facture = $facture;
        return $this;
    }

    public function getProduitId(): ?int
    {
        return $this->produitId;
    }

    public function setProduitId(?int $produitId): static
    {
        $this->produitId = $produitId;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function calculateMontants(): void
    {
        $quantite = (float) $this->quantite;
        $prixUnitaire = (float) $this->prixUnitaireHt;
        $tauxTva = (float) $this->tauxTva;

        $montantHt = $quantite * $prixUnitaire;
        $this->montantHt = number_format($montantHt, 2, '.', '');

        $montantTva = $montantHt * ($tauxTva / 100);
        $this->montantTva = number_format($montantTva, 2, '.', '');

        $montantTtc = $montantHt + $montantTva;
        $this->montantTtc = number_format($montantTtc, 2, '.', '');
    }

    public function getMontantHtFloat(): float
    {
        return (float) $this->montantHt;
    }

    public function getMontantTvaFloat(): float
    {
        return (float) $this->montantTva;
    }

    public function getMontantTtcFloat(): float
    {
        return (float) $this->montantTtc;
    }

    public function getQuantiteFloat(): float
    {
        return (float) $this->quantite;
    }

    public function getPrixUnitaireHtFloat(): float
    {
        return (float) $this->prixUnitaireHt;
    }
}
