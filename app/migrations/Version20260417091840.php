<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260417091840 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create workspace/project/collection/environment request model for MySQL 8 with JSON columns, LONGTEXT payload storage and supporting indexes.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_request (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, method VARCHAR(10) NOT NULL, url LONGTEXT NOT NULL, headers JSON NOT NULL, query_params JSON NOT NULL, body JSON DEFAULT NULL, auth_config JSON DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, collection_id INT NOT NULL, folder_id INT DEFAULT NULL, created_by_id INT NOT NULL, updated_by_id INT NOT NULL, INDEX IDX_D6A9FBF8514956FD (collection_id), INDEX IDX_D6A9FBF8162CB942 (folder_id), INDEX IDX_D6A9FBF8B03A8386 (created_by_id), INDEX IDX_D6A9FBF8896DBBDE (updated_by_id), INDEX idx_api_request_collection_updated_at (collection_id, updated_at), INDEX idx_api_request_folder_updated_at (folder_id, updated_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE api_request_version (id INT AUTO_INCREMENT NOT NULL, version_number INT NOT NULL, snapshot JSON NOT NULL, created_at DATETIME NOT NULL, api_request_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_B90599BD85D4C4B4 (api_request_id), INDEX IDX_B90599BDB03A8386 (created_by_id), UNIQUE INDEX uniq_api_request_version_number (api_request_id, version_number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `collection` (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, project_id INT NOT NULL, INDEX IDX_FC4D6532166D1F9C (project_id), INDEX idx_collection_project_sort_order (project_id, sort_order), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE collection_folder (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, collection_id INT NOT NULL, parent_id INT DEFAULT NULL, INDEX IDX_1E87F13B514956FD (collection_id), INDEX IDX_1E87F13B727ACA70 (parent_id), INDEX idx_collection_folder_collection_parent_sort (collection_id, parent_id, sort_order), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE environment (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, workspace_id INT NOT NULL, INDEX IDX_4626DE2282D40A1F (workspace_id), INDEX idx_environment_workspace_name (workspace_id, name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE environment_variable (id INT AUTO_INCREMENT NOT NULL, key_name VARCHAR(255) NOT NULL, value LONGTEXT DEFAULT NULL, is_secret TINYINT NOT NULL, enabled TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, environment_id INT NOT NULL, INDEX IDX_2871E931903E3A94 (environment_id), INDEX idx_environment_variable_environment_enabled (environment_id, enabled), UNIQUE INDEX uniq_environment_variable_key (environment_id, key_name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_request ADD CONSTRAINT FK_D6A9FBF8514956FD FOREIGN KEY (collection_id) REFERENCES `collection` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_request ADD CONSTRAINT FK_D6A9FBF8162CB942 FOREIGN KEY (folder_id) REFERENCES collection_folder (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE api_request ADD CONSTRAINT FK_D6A9FBF8B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_request ADD CONSTRAINT FK_D6A9FBF8896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_request_version ADD CONSTRAINT FK_B90599BD85D4C4B4 FOREIGN KEY (api_request_id) REFERENCES api_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_request_version ADD CONSTRAINT FK_B90599BDB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `collection` ADD CONSTRAINT FK_FC4D6532166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE collection_folder ADD CONSTRAINT FK_1E87F13B514956FD FOREIGN KEY (collection_id) REFERENCES `collection` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE collection_folder ADD CONSTRAINT FK_1E87F13B727ACA70 FOREIGN KEY (parent_id) REFERENCES collection_folder (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE environment ADD CONSTRAINT FK_4626DE2282D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE environment_variable ADD CONSTRAINT FK_2871E931903E3A94 FOREIGN KEY (environment_id) REFERENCES environment (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_request DROP FOREIGN KEY FK_D6A9FBF8514956FD');
        $this->addSql('ALTER TABLE api_request DROP FOREIGN KEY FK_D6A9FBF8162CB942');
        $this->addSql('ALTER TABLE api_request DROP FOREIGN KEY FK_D6A9FBF8B03A8386');
        $this->addSql('ALTER TABLE api_request DROP FOREIGN KEY FK_D6A9FBF8896DBBDE');
        $this->addSql('ALTER TABLE api_request_version DROP FOREIGN KEY FK_B90599BD85D4C4B4');
        $this->addSql('ALTER TABLE api_request_version DROP FOREIGN KEY FK_B90599BDB03A8386');
        $this->addSql('ALTER TABLE `collection` DROP FOREIGN KEY FK_FC4D6532166D1F9C');
        $this->addSql('ALTER TABLE collection_folder DROP FOREIGN KEY FK_1E87F13B514956FD');
        $this->addSql('ALTER TABLE collection_folder DROP FOREIGN KEY FK_1E87F13B727ACA70');
        $this->addSql('ALTER TABLE environment DROP FOREIGN KEY FK_4626DE2282D40A1F');
        $this->addSql('ALTER TABLE environment_variable DROP FOREIGN KEY FK_2871E931903E3A94');
        $this->addSql('DROP TABLE api_request');
        $this->addSql('DROP TABLE api_request_version');
        $this->addSql('DROP TABLE `collection`');
        $this->addSql('DROP TABLE collection_folder');
        $this->addSql('DROP TABLE environment');
        $this->addSql('DROP TABLE environment_variable');
    }
}
