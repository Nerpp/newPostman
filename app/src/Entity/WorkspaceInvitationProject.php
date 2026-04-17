<?php

namespace App\Entity;

use App\Repository\WorkspaceInvitationProjectRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkspaceInvitationProjectRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_invitation_project', columns: ['workspace_invitation_id', 'project_id'])]
class WorkspaceInvitationProject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceInvitation::class, inversedBy: 'workspaceInvitationProjects')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceInvitation $workspaceInvitation;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorkspaceInvitation(): WorkspaceInvitation
    {
        return $this->workspaceInvitation;
    }

    public function setWorkspaceInvitation(WorkspaceInvitation $workspaceInvitation): static
    {
        $this->workspaceInvitation = $workspaceInvitation;

        return $this;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function setProject(Project $project): static
    {
        $this->project = $project;

        return $this;
    }
}
