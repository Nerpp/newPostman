<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417141058 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align existing MySQL api_request columns with the web/API code by renaming query_parameters/auth to query_params/auth_config.';
    }

    public function up(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $columns = $this->connection->fetchFirstColumn("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'api_request'");
        $columns = array_map('strval', $columns);

        if (\in_array('query_parameters', $columns, true) && !\in_array('query_params', $columns, true)) {
            $this->addSql('ALTER TABLE api_request CHANGE query_parameters query_params JSON NOT NULL');
        }

        if (\in_array('auth', $columns, true) && !\in_array('auth_config', $columns, true)) {
            $this->addSql('ALTER TABLE api_request CHANGE auth auth_config JSON DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $columns = $this->connection->fetchFirstColumn("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'api_request'");
        $columns = array_map('strval', $columns);

        if (\in_array('query_params', $columns, true) && !\in_array('query_parameters', $columns, true)) {
            $this->addSql('ALTER TABLE api_request CHANGE query_params query_parameters JSON NOT NULL');
        }

        if (\in_array('auth_config', $columns, true) && !\in_array('auth', $columns, true)) {
            $this->addSql('ALTER TABLE api_request CHANGE auth_config auth JSON DEFAULT NULL');
        }
    }
}
