<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251227100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add table lignes_facture for invoice lines';
    }

    public function up(Schema $schema): void
    {
        // create table if not exists
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_facture (
  id INT AUTO_INCREMENT NOT NULL,
  facture_id INT NOT NULL,
  produit_id INT DEFAULT NULL,
  description VARCHAR(500) NOT NULL,
  quantite NUMERIC(10,3) NOT NULL,
  prix_unitaire_ht NUMERIC(10,2) NOT NULL,
  taux_tva NUMERIC(5,2) NOT NULL,
  montant_ht NUMERIC(10,2) NOT NULL,
  montant_tva NUMERIC(10,2) NOT NULL,
  montant_ttc NUMERIC(10,2) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_facture (facture_id),
  INDEX idx_produit (produit_id),
  PRIMARY KEY(id)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB;
SQL
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS lignes_facture');
    }
}
