<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'produits')]
#[ORM\Index(columns: ['reference'], name: 'idx_reference')]
#[ORM\Index(columns: ['categorie_id'], name: 'idx_categorie')]
#[ORM\Index(columns: ['est_actif'], name: 'idx_actif')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $descriptionCourte = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixHt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixTtc = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $tauxTva = null;

    #[ORM\Column(nullable: true)]
    private ?int $categorieId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column]
    private ?int $stockDisponible = 0;

    #[ORM\Column]
    private ?int $stockAlerte = 5;

    #[ORM\Column(length: 50, options: ['default' => 'unité'])]
    private ?string $uniteVente = 'unité';

    #[ORM\Column(options: ['default' => 1])]
    private ?bool $estActif = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->estActif = true;
        $this->stockDisponible = 0;
        $this->stockAlerte = 5;
        $this->uniteVente = 'unité';
    }

    // Getters et Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getDescriptionCourte(): ?string
    {
        return $this->descriptionCourte;
    }

    public function setDescriptionCourte(?string $descriptionCourte): static
    {
        $this->descriptionCourte = $descriptionCourte;
        return $this;
    }

    public function getPrixHt(): ?string
    {
        return $this->prixHt;
    }

    public function setPrixHt(string $prixHt): static
    {
        $this->prixHt = $prixHt;
        return $this;
    }

    public function getPrixTtc(): ?string
    {
        return $this->prixTtc;
    }

    public function setPrixTtc(string $prixTtc): static
    {
        $this->prixTtc = $prixTtc;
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

    public function getCategorieId(): ?int
    {
        return $this->categorieId;
    }

    public function setCategorieId(?int $categorieId): static
    {
        $this->categorieId = $categorieId;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): static
    {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    public function getStockDisponible(): ?int
    {
        return $this->stockDisponible;
    }

    public function setStockDisponible(int $stockDisponible): static
    {
        $this->stockDisponible = $stockDisponible;
        return $this;
    }

    public function getStockAlerte(): ?int
    {
        return $this->stockAlerte;
    }

    public function setStockAlerte(int $stockAlerte): static
    {
        $this->stockAlerte = $stockAlerte;
        return $this;
    }

    public function getUniteVente(): ?string
    {
        return $this->uniteVente;
    }

    public function setUniteVente(string $uniteVente): static
    {
        $this->uniteVente = $uniteVente;
        return $this;
    }

    public function isEstActif(): ?bool
    {
        return $this->estActif;
    }

    public function setEstActif(bool $estActif): static
    {
        $this->estActif = $estActif;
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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // Méthodes utilitaires

    /**
     * Calculer le prix TTC à partir du prix HT et de la TVA
     */
    public function calculatePrixTtc(): void
    {
        if ($this->prixHt && $this->tauxTva) {
            $ht = (float) $this->prixHt;
            $tva = (float) $this->tauxTva;
            $this->prixTtc = number_format($ht * (1 + $tva / 100), 2, '.', '');
        }
    }

    /**
     * Calculer le prix HT à partir du prix TTC et de la TVA
     */
    public function calculatePrixHt(): void
    {
        if ($this->prixTtc && $this->tauxTva) {
            $ttc = (float) $this->prixTtc;
            $tva = (float) $this->tauxTva;
            $this->prixHt = number_format($ttc / (1 + $tva / 100), 2, '.', '');
        }
    }

    /**
     * Vérifier si le stock est en alerte
     */
    public function isStockAlerte(): bool
    {
        return $this->stockDisponible <= $this->stockAlerte;
    }

    /**
     * Vérifier si le produit est en rupture de stock
     */
    public function isRuptureStock(): bool
    {
        return $this->stockDisponible <= 0;
    }

    /**
     * Ajouter du stock
     */
    public function ajouterStock(int $quantite): void
    {
        $this->stockDisponible += $quantite;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Retirer du stock
     */
    public function retirerStock(int $quantite): void
    {
        $this->stockDisponible -= $quantite;
        if ($this->stockDisponible < 0) {
            $this->stockDisponible = 0;
        }
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Obtenir le montant de la TVA
     */
    public function getMontantTva(): float
    {
        return (float) $this->prixTtc - (float) $this->prixHt;
    }
}
