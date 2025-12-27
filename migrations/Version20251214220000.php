<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251214220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Repair migration: recreate tables accidentally dropped';
    }

    public function up(Schema $schema): void
    {
        // Create essential tables with minimal columns/indexes to avoid MySQL index length issues
        $this->addSql("CREATE TABLE IF NOT EXISTS clients (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) DEFAULT NULL, adresse LONGTEXT DEFAULT NULL, pays VARCHAR(100) DEFAULT 'Cameroun', type_client VARCHAR(50) DEFAULT 'particulier', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS produits (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(50) DEFAULT NULL, nom VARCHAR(200) DEFAULT NULL, prix_ht NUMERIC(10,2) DEFAULT '0.00', prix_ttc NUMERIC(10,2) DEFAULT '0.00', taux_tva NUMERIC(5,2) DEFAULT '20.00', stock_disponible INT DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS ventes (id INT AUTO_INCREMENT NOT NULL, numero_ticket VARCHAR(50) DEFAULT NULL, client_id INT DEFAULT NULL, utilisateur_id INT DEFAULT NULL, type_vente VARCHAR(50) DEFAULT 'comptoir', statut VARCHAR(50) DEFAULT 'en_cours', sous_total NUMERIC(10,2) DEFAULT '0.00', montant_tva NUMERIC(10,2) DEFAULT '0.00', montant_total NUMERIC(10,2) DEFAULT '0.00', montant_paye NUMERIC(10,2) DEFAULT '0.00', mode_paiement VARCHAR(50) DEFAULT 'especes', date_vente DATETIME DEFAULT CURRENT_TIMESTAMP, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS lignes_vente (id INT AUTO_INCREMENT NOT NULL, vente_id INT DEFAULT NULL, produit_id INT DEFAULT NULL, quantite NUMERIC(10,3) DEFAULT '1.000', prix_unitaire_ht NUMERIC(10,2) DEFAULT '0.00', taux_tva NUMERIC(5,2) DEFAULT '20.00', montant_ht NUMERIC(10,2) DEFAULT '0.00', montant_ttc NUMERIC(10,2) DEFAULT '0.00', remise_pourcent NUMERIC(5,2) DEFAULT '0.00', remise_montant NUMERIC(10,2) DEFAULT '0.00', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4");
    }

    public function down(Schema $schema): void
    {
        // no-op: don't drop tables on rollback
    }
}
