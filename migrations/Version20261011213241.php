<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261011213241 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }


    public function up(Schema $schema): void
    {
        // Ajouter temporairement la colonne sans imposer de valeur.
        $this->addSql(
            'ALTER TABLE `order` ADD payment_status VARCHAR(30) DEFAULT NULL'
        );

        // Initialiser le statut de paiement des commandes existantes.
        $this->addSql(
            "UPDATE `order` SET payment_status = 'En attente' WHERE payment_status IS NULL"
        );

        // Rendre la colonne obligatoire une fois les anciennes commandes mises à jour.
        $this->addSql(
            'ALTER TABLE `order` MODIFY payment_status VARCHAR(30) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // Supprimer uniquement la colonne ajoutée par cette migration.
        $this->addSql(
            'ALTER TABLE `order` DROP payment_status'
        );
    }

}
