<?php

namespace App\Entity;

use App\Repository\VenteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VenteRepository::class)]
#[ORM\Table(name: 'ventes')]
#[ORM\Index(columns: ['numero_ticket'], name: 'idx_numero_ticket')]
#[ORM\Index(columns: ['client_id'], name: 'idx_client')]
#[ORM\Index(columns: ['date_vente'], name: 'idx_date_vente')]
#[ORM\Index(columns: ['statut'], name: 'idx_statut')]
class Vente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $numeroTicket = null;

    #[ORM\Column(nullable: true)]
    private ?int $sessionCaisseId = null;

    #[ORM\Column(nullable: true)]
    private ?int $clientId = null;

    #[ORM\Column(nullable: true)]
    private ?int $utilisateurId = null;

    #[ORM\Column(length: 50, options: ['default' => 'comptoir'])]
    private ?string $typeVente = 'comptoir';

    #[ORM\Column(length: 50, options: ['default' => 'en_cours'])]
    private ?string $statut = 'en_cours';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $sousTotal = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTva = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTotal = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantPaye = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $monnaieRendue = '0.00';

    #[ORM\Column(length: 50, options: ['default' => 'especes'])]
    private ?string $modePaiement = 'especes';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $infosPaiement = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $dateVente = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: LigneVente::class, mappedBy: 'vente', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->dateVente = new \DateTime();
        $this->statut = 'en_cours';
        $this->typeVente = 'comptoir';
        $this->modePaiement = 'especes';
        $this->sousTotal = '0.00';
        $this->montantTva = '0.00';
        $this->montantTotal = '0.00';
        $this->montantPaye = '0.00';
        $this->monnaieRendue = '0.00';
        $this->lignes = new ArrayCollection();
    }

    // Getters et Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroTicket(): ?string
    {
        return $this->numeroTicket;
    }

    public function setNumeroTicket(string $numeroTicket): static
    {
        $this->numeroTicket = $numeroTicket;
        return $this;
    }

    public function getSessionCaisseId(): ?int
    {
        return $this->sessionCaisseId;
    }

    public function setSessionCaisseId(?int $sessionCaisseId): static
    {
        $this->sessionCaisseId = $sessionCaisseId;
        return $this;
    }

    public function getClientId(): ?int
    {
        return $this->clientId;
    }

    public function setClientId(?int $clientId): static
    {
        $this->clientId = $clientId;
        return $this;
    }

    public function getUtilisateurId(): ?int
    {
        return $this->utilisateurId;
    }

    public function setUtilisateurId(?int $utilisateurId): static
    {
        $this->utilisateurId = $utilisateurId;
        return $this;
    }

    public function getTypeVente(): ?string
    {
        return $this->typeVente;
    }

    public function setTypeVente(string $typeVente): static
    {
        $this->typeVente = $typeVente;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getSousTotal(): ?string
    {
        return $this->sousTotal;
    }

    public function setSousTotal(string $sousTotal): static
    {
        $this->sousTotal = $sousTotal;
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

    public function getMontantTotal(): ?string
    {
        return $this->montantTotal;
    }

    public function setMontantTotal(string $montantTotal): static
    {
        $this->montantTotal = $montantTotal;
        return $this;
    }

    public function getMontantPaye(): ?string
    {
        return $this->montantPaye;
    }

    public function setMontantPaye(string $montantPaye): static
    {
        $this->montantPaye = $montantPaye;
        return $this;
    }

    public function getMonnaieRendue(): ?string
    {
        return $this->monnaieRendue;
    }

    public function setMonnaieRendue(string $monnaieRendue): static
    {
        $this->monnaieRendue = $monnaieRendue;
        return $this;
    }

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(string $modePaiement): static
    {
        $this->modePaiement = $modePaiement;
        return $this;
    }

    public function getInfosPaiement(): ?string
    {
        return $this->infosPaiement;
    }

    public function setInfosPaiement(?string $infosPaiement): static
    {
        $this->infosPaiement = $infosPaiement;
        return $this;
    }

    public function getDateVente(): ?\DateTimeInterface
    {
        return $this->dateVente;
    }

    public function setDateVente(\DateTimeInterface $dateVente): static
    {
        $this->dateVente = $dateVente;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;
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
     * Calculer la monnaie à rendre
     */
    public function calculateMonnaieRendue(): void
    {
        $paye = (float) $this->montantPaye;
        $total = (float) $this->montantTotal;
        $monnaie = $paye - $total;

        $this->monnaieRendue = number_format(max(0, $monnaie), 2, '.', '');
    }

    /**
     * Vérifier si la vente est payée complètement
     */
    public function isPayeComplet(): bool
    {
        return (float) $this->montantPaye >= (float) $this->montantTotal;
    }

    /**
     * Obtenir le montant restant à payer
     */
    public function getMontantRestant(): float
    {
        $paye = (float) $this->montantPaye;
        $total = (float) $this->montantTotal;
        return max(0, $total - $paye);
    }

    /**
     * Valider la vente
     */
    public function valider(): void
    {
        if ($this->isPayeComplet()) {
            $this->statut = 'validee';
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    /**
     * Annuler la vente
     */
    public function annuler(): void
    {
        $this->statut = 'annulee';
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Vérifier si la vente est validée
     */
    public function isValidee(): bool
    {
        return $this->statut === 'validee';
    }

    /**
     * Vérifier si la vente est annulée
     */
    public function isAnnulee(): bool
    {
        return $this->statut === 'annulee';
    }

    /**
     * Vérifier si la vente est en cours
     */
    public function isEnCours(): bool
    {
        return $this->statut === 'en_cours';
    }

    /**
     * Calculer les montants (sous-total, TVA, total)
     */
    public function calculateMontants(float $sousTotal, float $tauxTva = 20.0): void
    {
        $this->sousTotal = number_format($sousTotal, 2, '.', '');
        $montantTva = $sousTotal * ($tauxTva / 100);
        $this->montantTva = number_format($montantTva, 2, '.', '');
        $this->montantTotal = number_format($sousTotal + $montantTva, 2, '.', '');
    }

    /**
     * Récupérer les lignes de vente
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    /**
     * Ajouter une ligne de vente
     */
    public function addLigne(LigneVente $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setVente($this);
        }
        return $this;
    }

    /**
     * Supprimer une ligne de vente
     */
    public function removeLigne(LigneVente $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            if ($ligne->getVente() === $this) {
                $ligne->setVente(null);
            }
        }
        return $this;
    }
}

