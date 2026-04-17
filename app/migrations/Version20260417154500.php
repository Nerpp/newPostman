<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417154500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add reusable project auth profiles and request auth mode fields using MySQL JSON and LONGTEXT columns.';
    }

    public function up(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $this->addSql('CREATE TABLE project_auth_profile (id INT AUTO_INCREMENT NOT NULL, project_id INT NOT NULL, created_by_id INT NOT NULL, updated_by_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, type VARCHAR(32) NOT NULL, description LONGTEXT DEFAULT NULL, config_encrypted LONGTEXT NOT NULL, config_preview JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_31E8F7DA166D1F9C (project_id), INDEX IDX_31E8F7DAB03A8386 (created_by_id), INDEX IDX_31E8F7DA896DBBDE (updated_by_id), INDEX idx_project_auth_profile_project_updated_at (project_id, updated_at), INDEX idx_project_auth_profile_project_name (project_id, name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE project_auth_profile ADD CONSTRAINT FK_31E8F7DA166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_auth_profile ADD CONSTRAINT FK_31E8F7DAB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_auth_profile ADD CONSTRAINT FK_31E8F7DA896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id) ON DELETE SET NULL');

        $this->addSql("ALTER TABLE api_request ADD auth_mode VARCHAR(32) NOT NULL DEFAULT 'none'");
        $this->addSql('ALTER TABLE api_request ADD auth_profile_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE api_request ADD auth_override_encrypted LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE api_request ADD auth_override_preview JSON DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_api_request_auth_profile ON api_request (auth_profile_id)');
        $this->addSql('ALTER TABLE api_request ADD CONSTRAINT FK_D6A9FBF89D483A3E FOREIGN KEY (auth_profile_id) REFERENCES project_auth_profile (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $platformClass = $this->connection->getDatabasePlatform()::class;
        $this->abortIf(!str_contains(strtolower($platformClass), 'mysql'), 'This migration only supports MySQL.');

        $this->addSql('ALTER TABLE api_request DROP FOREIGN KEY FK_D6A9FBF89D483A3E');
        $this->addSql('DROP INDEX idx_api_request_auth_profile ON api_request');
        $this->addSql('ALTER TABLE api_request DROP auth_override_preview, DROP auth_override_encrypted, DROP auth_profile_id, DROP auth_mode');

        $this->addSql('ALTER TABLE project_auth_profile DROP FOREIGN KEY FK_31E8F7DA166D1F9C');
        $this->addSql('ALTER TABLE project_auth_profile DROP FOREIGN KEY FK_31E8F7DAB03A8386');
        $this->addSql('ALTER TABLE project_auth_profile DROP FOREIGN KEY FK_31E8F7DA896DBBDE');
        $this->addSql('DROP TABLE project_auth_profile');
    }
}
