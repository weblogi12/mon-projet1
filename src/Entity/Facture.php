<?php

namespace App\Entity;

use App\Repository\FactureRepository;
use App\Entity\LigneFacture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FactureRepository::class)]
#[ORM\Table(name: 'factures')]
#[ORM\Index(columns: ['numero_facture'], name: 'idx_numero_facture')]
#[ORM\Index(columns: ['client_id'], name: 'idx_client')]
#[ORM\Index(columns: ['statut'], name: 'idx_statut')]
#[ORM\Index(columns: ['date_facture'], name: 'idx_date_facture')]
class Facture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'numero_facture', length: 50, unique: true)]
    private ?string $numeroFacture = null;

    #[ORM\Column(name: 'vente_id', nullable: true)]
    private ?int $venteId = null;

    #[ORM\Column(name: 'client_id')]
    private ?int $clientId = null;

    #[ORM\Column(name: 'utilisateur_id')]
    private ?int $utilisateurId = null;

    #[ORM\Column(length: 20, options: ['default' => 'brouillon'])]
    private ?string $statut = 'brouillon';

    #[ORM\Column(name: 'date_facture', type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateFacture = null;

    #[ORM\Column(name: 'date_echeance', type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateEcheance = null;

    #[ORM\Column(name: 'conditions_paiement', length: 100, nullable: true)]
    private ?string $conditionsPaiement = '30 jours net';

    #[ORM\Column(name: 'sous_total', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $sousTotal = '0.00';

    #[ORM\Column(name: 'montant_tva', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTva = '0.00';

    #[ORM\Column(name: 'montant_total', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantTotal = '0.00';

    #[ORM\Column(name: 'montant_paye', type: Types::DECIMAL, precision: 10, scale: 2, options: ['default' => '0.00'])]
    private ?string $montantPaye = '0.00';

    #[ORM\Column(name: 'montant_restant', type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantRestant = '0.00';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\OneToMany(mappedBy: 'facture', targetEntity: LigneFacture::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    #[ORM\Column(name: 'terms_conditions', type: Types::TEXT, nullable: true)]
    private ?string $termsConditions = null;

    #[ORM\Column(name: 'est_imprimee', options: ['default' => false])]
    private ?bool $estImprimee = false;

    #[ORM\Column(name: 'envoye_par_email', options: ['default' => false])]
    private ?bool $envoyeParEmail = false;

    #[ORM\Column(name: 'created_at')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'updated_at', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->dateFacture = new \DateTime();
        $this->dateEcheance = new \DateTime('+30 days');
        $this->statut = 'brouillon';
        $this->sousTotal = '0.00';
        $this->montantTva = '0.00';
        $this->montantTotal = '0.00';
        $this->montantPaye = '0.00';
        $this->montantRestant = '0.00';
        $this->estImprimee = false;
        $this->envoyeParEmail = false;
        $this->lignes = new ArrayCollection();
    }

    // Getters et Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroFacture(): ?string
    {
        return $this->numeroFacture;
    }

    public function setNumeroFacture(string $numeroFacture): static
    {
        $this->numeroFacture = $numeroFacture;
        return $this;
    }

    public function getVenteId(): ?int
    {
        return $this->venteId;
    }

    public function setVenteId(?int $venteId): static
    {
        $this->venteId = $venteId;
        return $this;
    }

    public function getClientId(): ?int
    {
        return $this->clientId;
    }

    public function setClientId(int $clientId): static
    {
        $this->clientId = $clientId;
        return $this;
    }

    public function getUtilisateurId(): ?int
    {
        return $this->utilisateurId;
    }

    public function setUtilisateurId(int $utilisateurId): static
    {
        $this->utilisateurId = $utilisateurId;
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

    public function getDateFacture(): ?\DateTimeInterface
    {
        return $this->dateFacture;
    }

    public function setDateFacture(\DateTimeInterface $dateFacture): static
    {
        $this->dateFacture = $dateFacture;
        return $this;
    }

    public function getDateEcheance(): ?\DateTimeInterface
    {
        return $this->dateEcheance;
    }

    public function setDateEcheance(\DateTimeInterface $dateEcheance): static
    {
        $this->dateEcheance = $dateEcheance;
        return $this;
    }

    public function getConditionsPaiement(): ?string
    {
        return $this->conditionsPaiement;
    }

    public function setConditionsPaiement(?string $conditionsPaiement): static
    {
        $this->conditionsPaiement = $conditionsPaiement;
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

    public function getMontantRestant(): ?string
    {
        return $this->montantRestant;
    }

    public function setMontantRestant(string $montantRestant): static
    {
        $this->montantRestant = $montantRestant;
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

    public function getTermsConditions(): ?string
    {
        return $this->termsConditions;
    }

    public function setTermsConditions(?string $termsConditions): static
    {
        $this->termsConditions = $termsConditions;
        return $this;
    }

    public function isEstImprimee(): ?bool
    {
        return $this->estImprimee;
    }

    public function setEstImprimee(bool $estImprimee): static
    {
        $this->estImprimee = $estImprimee;
        return $this;
    }

    public function isEnvoyeParEmail(): ?bool
    {
        return $this->envoyeParEmail;
    }

    public function setEnvoyeParEmail(bool $envoyeParEmail): static
    {
        $this->envoyeParEmail = $envoyeParEmail;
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

    /**
     * @return Collection|LigneFacture[]
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneFacture $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setFacture($this);
        }

        return $this;
    }

    public function removeLigne(LigneFacture $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            // set the owning side to null (unless already changed)
            if ($ligne->getFacture() === $this) {
                $ligne->setFacture(null);
            }
        }

        return $this;
    }

    // Méthodes utilitaires

    /**
     * Vérifier si la facture est payée intégralement
     */
    public function isPayee(): bool
    {
        return $this->statut === 'payee' || (float) $this->montantRestant <= 0;
    }

    /**
     * Vérifier si la facture est en retard
     */
    public function isEnRetard(): bool
    {
        if ($this->isPayee()) {
            return false;
        }

        $today = new \DateTime();
        return $this->dateEcheance < $today;
    }

    /**
     * Obtenir le nombre de jours avant/après l'échéance
     */
    public function getJoursEcheance(): int
    {
        $today = new \DateTime();
        $interval = $today->diff($this->dateEcheance);

        return $interval->invert ? -$interval->days : $interval->days;
    }

    /**
     * Calculer le pourcentage payé
     */
    public function getPourcentagePaye(): float
    {
        $total = (float) $this->montantTotal;
        if ($total == 0) {
            return 0;
        }

        $paye = (float) $this->montantPaye;
        return ($paye / $total) * 100;
    }

    /**
     * Marquer comme imprimée
     */
    public function marquerImprimee(): void
    {
        $this->estImprimee = true;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Marquer comme envoyée par email
     */
    public function marquerEnvoyee(): void
    {
        $this->envoyeParEmail = true;
        $this->statut = 'envoyee';
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Valider la facture
     */
    public function valider(): void
    {
        $this->statut = 'validee';
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Enregistrer un paiement
     */
    public function enregistrerPaiement(float $montant): void
    {
        $nouveauMontantPaye = (float) $this->montantPaye + $montant;
        $this->montantPaye = number_format($nouveauMontantPaye, 2, '.', '');

        $montantRestant = (float) $this->montantTotal - $nouveauMontantPaye;
        $this->montantRestant = number_format(max(0, $montantRestant), 2, '.', '');

        if ($montantRestant <= 0) {
            $this->statut = 'payee';
        }

        $this->updatedAt = new \DateTimeImmutable();
    }
}
