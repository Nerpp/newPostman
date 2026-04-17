<?php

namespace App\Entity;

use App\Repository\WorkspaceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkspaceRepository::class)]
class Workspace
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, WorkspaceMember> */
    #[ORM\OneToMany(mappedBy: 'workspace', targetEntity: WorkspaceMember::class, orphanRemoval: true)]
    private Collection $members;

    /** @var Collection<int, WorkspaceInvitation> */
    #[ORM\OneToMany(mappedBy: 'workspace', targetEntity: WorkspaceInvitation::class, orphanRemoval: true)]
    private Collection $invitations;

    /** @var Collection<int, Project> */
    #[ORM\OneToMany(mappedBy: 'workspace', targetEntity: Project::class, orphanRemoval: true)]
    private Collection $projects;

    /** @var Collection<int, Environment> */
    #[ORM\OneToMany(mappedBy: 'workspace', targetEntity: Environment::class, orphanRemoval: true)]
    private Collection $environments;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->members = new ArrayCollection();
        $this->invitations = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->environments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, WorkspaceMember> */
    public function getMembers(): Collection
    {
        return $this->members;
    }

    /** @return Collection<int, WorkspaceInvitation> */
    public function getInvitations(): Collection
    {
        return $this->invitations;
    }

    /** @return Collection<int, Project> */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    /** @return Collection<int, Environment> */
    public function getEnvironments(): Collection
    {
        return $this->environments;
    }
}
