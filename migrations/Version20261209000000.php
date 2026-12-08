<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index product names within each vendor for catalog name disambiguation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_products_vendor_product_name ON products (vendor_fk, product_name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_products_vendor_product_name');
    }
}
