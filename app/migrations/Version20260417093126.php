<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260417093126 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add audit logs, request execution history and encrypted LONGTEXT secret storage with MySQL JSON metadata columns.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NOT NULL, entity_id INT DEFAULT NULL, metadata JSON DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_F6E1C0F5A76ED395 (user_id), INDEX idx_audit_log_entity (entity_type, entity_id), INDEX idx_audit_log_created_at (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE request_execution (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, request_method VARCHAR(10) NOT NULL, request_url LONGTEXT NOT NULL, request_snapshot JSON NOT NULL, response_status_code INT DEFAULT NULL, response_headers JSON DEFAULT NULL, response_body LONGTEXT DEFAULT NULL, response_body_size INT DEFAULT NULL, duration_ms INT DEFAULT NULL, error_message LONGTEXT DEFAULT NULL, metadata JSON DEFAULT NULL, executed_at DATETIME NOT NULL, api_request_id INT NOT NULL, environment_id INT DEFAULT NULL, executed_by_id INT NOT NULL, INDEX IDX_4951269D85D4C4B4 (api_request_id), INDEX IDX_4951269D903E3A94 (environment_id), INDEX IDX_4951269D8B35AB5C (executed_by_id), INDEX idx_request_execution_api_request_executed_at (api_request_id, executed_at), INDEX idx_request_execution_environment_executed_at (environment_id, executed_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F5A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE request_execution ADD CONSTRAINT FK_4951269D85D4C4B4 FOREIGN KEY (api_request_id) REFERENCES api_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE request_execution ADD CONSTRAINT FK_4951269D903E3A94 FOREIGN KEY (environment_id) REFERENCES environment (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE request_execution ADD CONSTRAINT FK_4951269D8B35AB5C FOREIGN KEY (executed_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_request ADD encrypted_secrets LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE environment_variable ADD encrypted_value LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F5A76ED395');
        $this->addSql('ALTER TABLE request_execution DROP FOREIGN KEY FK_4951269D85D4C4B4');
        $this->addSql('ALTER TABLE request_execution DROP FOREIGN KEY FK_4951269D903E3A94');
        $this->addSql('ALTER TABLE request_execution DROP FOREIGN KEY FK_4951269D8B35AB5C');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE request_execution');
        $this->addSql('ALTER TABLE api_request DROP encrypted_secrets');
        $this->addSql('ALTER TABLE environment_variable DROP encrypted_value');
    }
}
