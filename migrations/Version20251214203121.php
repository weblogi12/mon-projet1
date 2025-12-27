<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251214203121 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE lignes_vente (id INT AUTO_INCREMENT NOT NULL, vente_id INT DEFAULT NULL, produit_id INT NOT NULL, quantite NUMERIC(10, 3) NOT NULL, prix_unitaire_ht NUMERIC(10, 2) NOT NULL, prix_unitaire_ttc NUMERIC(10, 2) NOT NULL, taux_tva NUMERIC(5, 2) NOT NULL, montant_ht NUMERIC(10, 2) NOT NULL, montant_tva NUMERIC(10, 2) NOT NULL, montant_ttc NUMERIC(10, 2) NOT NULL, remise_pourcent NUMERIC(5, 2) DEFAULT NULL, remise_montant NUMERIC(10, 2) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_vente (vente_id), INDEX idx_produit (produit_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE produits (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(50) NOT NULL, nom VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, description_courte VARCHAR(500) DEFAULT NULL, prix_ht NUMERIC(10, 2) NOT NULL, prix_ttc NUMERIC(10, 2) NOT NULL, taux_tva NUMERIC(5, 2) NOT NULL, categorie_id INT DEFAULT NULL, image_url VARCHAR(500) DEFAULT NULL, stock_disponible INT NOT NULL, stock_alerte INT NOT NULL, unite_vente VARCHAR(50) DEFAULT \'unité\' NOT NULL, est_actif TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_BE2DDF8CAEA34913 (reference), INDEX idx_reference (reference), INDEX idx_categorie (categorie_id), INDEX idx_actif (est_actif), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ventes (id INT AUTO_INCREMENT NOT NULL, numero_ticket VARCHAR(50) NOT NULL, session_caisse_id INT DEFAULT NULL, client_id INT DEFAULT NULL, utilisateur_id INT DEFAULT NULL, type_vente VARCHAR(50) DEFAULT \'comptoir\' NOT NULL, statut VARCHAR(50) DEFAULT \'en_cours\' NOT NULL, sous_total NUMERIC(10, 2) NOT NULL, montant_tva NUMERIC(10, 2) NOT NULL, montant_total NUMERIC(10, 2) NOT NULL, montant_paye NUMERIC(10, 2) NOT NULL, monnaie_rendue NUMERIC(10, 2) NOT NULL, mode_paiement VARCHAR(50) DEFAULT \'especes\' NOT NULL, infos_paiement LONGTEXT DEFAULT NULL, date_vente DATETIME NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_64EC489ACF67BE99 (numero_ticket), INDEX idx_numero_ticket (numero_ticket), INDEX idx_client (client_id), INDEX idx_date_vente (date_vente), INDEX idx_statut (statut), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE lignes_vente ADD CONSTRAINT FK_2C75097E7DC7170A FOREIGN KEY (vente_id) REFERENCES ventes (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE lignes_vente DROP FOREIGN KEY FK_2C75097E7DC7170A');
        $this->addSql('DROP TABLE lignes_vente');
        $this->addSql('DROP TABLE produits');
        $this->addSql('DROP TABLE ventes');
    }
}
