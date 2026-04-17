<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417141149 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Force api_request legacy MySQL column names to the current schema expected by Doctrine mappings.';
    }

    public function up(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $columns = $this->connection->createSchemaManager()->listTableColumns('api_request');

        if (isset($columns['query_parameters']) && !isset($columns['query_params'])) {
            $this->addSql('ALTER TABLE api_request CHANGE COLUMN query_parameters query_params JSON NOT NULL');
        }

        if (isset($columns['auth']) && !isset($columns['auth_config'])) {
            $this->addSql('ALTER TABLE api_request CHANGE COLUMN auth auth_config JSON DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $columns = $this->connection->createSchemaManager()->listTableColumns('api_request');

        if (isset($columns['query_params']) && !isset($columns['query_parameters'])) {
            $this->addSql('ALTER TABLE api_request CHANGE COLUMN query_params query_parameters JSON NOT NULL');
        }

        if (isset($columns['auth_config']) && !isset($columns['auth'])) {
            $this->addSql('ALTER TABLE api_request CHANGE COLUMN auth_config auth JSON DEFAULT NULL');
        }
    }
}
