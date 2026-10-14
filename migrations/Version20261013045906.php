<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261013045906 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_64C19C15E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE product ADD category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04AD12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_D34A04AD12469DE2 ON product (category_id)');
    }

    public function down(Schema $schema): void
    {
        // Supprimer d'abord la clé étrangère.
        $this->addSql(
            'ALTER TABLE product DROP FOREIGN KEY FK_D34A04AD12469DE2'
        );

        // Supprimer l'index de la clé étrangère.
        $this->addSql(
            'DROP INDEX IDX_D34A04AD12469DE2 ON product'
        );

        // Retirer la colonne category_id de product.
        $this->addSql(
            'ALTER TABLE product DROP category_id'
        );

        // Supprimer la table category en dernier.
        $this->addSql('DROP TABLE category');
    }
}
