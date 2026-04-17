<?php

namespace App\Entity;

use App\Repository\ProjectAuthProfileRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectAuthProfileRepository::class)]
#[ORM\Index(name: 'idx_project_auth_profile_project_updated_at', columns: ['project_id', 'updated_at'])]
#[ORM\Index(name: 'idx_project_auth_profile_project_name', columns: ['project_id', 'name'])]
class ProjectAuthProfile
{
    public const TYPE_BASIC = 'basic';
    public const TYPE_BEARER = 'bearer';
    public const TYPE_API_KEY = 'api_key';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Project::class, inversedBy: 'authProfiles')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 32)]
    private string $type = self::TYPE_BEARER;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $description = null;

    #[ORM\Column(type: 'text', columnDefinition: 'LONGTEXT NOT NULL')]
    private string $configEncrypted;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $configPreview = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $createdBy;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $updatedBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public static function allowedTypes(): array
    {
        return [
            self::TYPE_BASIC,
            self::TYPE_BEARER,
            self::TYPE_API_KEY,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        $this->touch();

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        $this->touch();

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        $this->touch();

        return $this;
    }

    public function getConfigEncrypted(): string
    {
        return $this->configEncrypted;
    }

    public function setConfigEncrypted(string $configEncrypted): static
    {
        $this->configEncrypted = $configEncrypted;
        $this->touch();

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getConfigPreview(): ?array
    {
        return $this->configPreview;
    }

    /** @param array<string, mixed>|null $configPreview */
    public function setConfigPreview(?array $configPreview): static
    {
        $this->configPreview = $configPreview;
        $this->touch();

        return $this;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): static
    {
        $this->updatedBy = $updatedBy;
        $this->touch();

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }
}
