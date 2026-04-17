<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260417090611 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, workspace_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_2FB3D0EE82D40A1F (workspace_id), INDEX IDX_2FB3D0EEB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project_member (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(20) NOT NULL, joined_at DATETIME NOT NULL, project_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_67401132166D1F9C (project_id), INDEX IDX_67401132A76ED395 (user_id), UNIQUE INDEX uniq_project_member (project_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE workspace (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, owner_id INT NOT NULL, INDEX IDX_8D9400197E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE workspace_invitation (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, role VARCHAR(20) NOT NULL, token VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, workspace_id INT NOT NULL, invited_by_id INT NOT NULL, UNIQUE INDEX UNIQ_18AAE8AD5F37A13B (token), INDEX IDX_18AAE8AD82D40A1F (workspace_id), INDEX IDX_18AAE8ADA7B4A7E3 (invited_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE workspace_invitation_project (id INT AUTO_INCREMENT NOT NULL, workspace_invitation_id INT NOT NULL, project_id INT NOT NULL, INDEX IDX_B2EBC57517453809 (workspace_invitation_id), INDEX IDX_B2EBC575166D1F9C (project_id), UNIQUE INDEX uniq_invitation_project (workspace_invitation_id, project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE workspace_member (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(20) NOT NULL, joined_at DATETIME NOT NULL, workspace_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_40242BD082D40A1F (workspace_id), INDEX IDX_40242BD0A76ED395 (user_id), UNIQUE INDEX uniq_workspace_member (workspace_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EEB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_member ADD CONSTRAINT FK_67401132166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_member ADD CONSTRAINT FK_67401132A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace ADD CONSTRAINT FK_8D9400197E3C61F9 FOREIGN KEY (owner_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_invitation ADD CONSTRAINT FK_18AAE8AD82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_invitation ADD CONSTRAINT FK_18AAE8ADA7B4A7E3 FOREIGN KEY (invited_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_invitation_project ADD CONSTRAINT FK_B2EBC57517453809 FOREIGN KEY (workspace_invitation_id) REFERENCES workspace_invitation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_invitation_project ADD CONSTRAINT FK_B2EBC575166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_member ADD CONSTRAINT FK_40242BD082D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_member ADD CONSTRAINT FK_40242BD0A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE82D40A1F');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EEB03A8386');
        $this->addSql('ALTER TABLE project_member DROP FOREIGN KEY FK_67401132166D1F9C');
        $this->addSql('ALTER TABLE project_member DROP FOREIGN KEY FK_67401132A76ED395');
        $this->addSql('ALTER TABLE workspace DROP FOREIGN KEY FK_8D9400197E3C61F9');
        $this->addSql('ALTER TABLE workspace_invitation DROP FOREIGN KEY FK_18AAE8AD82D40A1F');
        $this->addSql('ALTER TABLE workspace_invitation DROP FOREIGN KEY FK_18AAE8ADA7B4A7E3');
        $this->addSql('ALTER TABLE workspace_invitation_project DROP FOREIGN KEY FK_B2EBC57517453809');
        $this->addSql('ALTER TABLE workspace_invitation_project DROP FOREIGN KEY FK_B2EBC575166D1F9C');
        $this->addSql('ALTER TABLE workspace_member DROP FOREIGN KEY FK_40242BD082D40A1F');
        $this->addSql('ALTER TABLE workspace_member DROP FOREIGN KEY FK_40242BD0A76ED395');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE project_member');
        $this->addSql('DROP TABLE workspace');
        $this->addSql('DROP TABLE workspace_invitation');
        $this->addSql('DROP TABLE workspace_invitation_project');
        $this->addSql('DROP TABLE workspace_member');
    }
}
