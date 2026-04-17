<?php

namespace App\Entity;

use App\Repository\EnvironmentVariableRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EnvironmentVariableRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_environment_variable_key', columns: ['environment_id', 'key_name'])]
#[ORM\Index(name: 'idx_environment_variable_environment_enabled', columns: ['environment_id', 'enabled'])]
class EnvironmentVariable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Environment::class, inversedBy: 'variables')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Environment $environment;

    #[ORM\Column(name: 'key_name', length: 255)]
    private string $keyName;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $value = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $encryptedValue = null;

    #[ORM\Column]
    private bool $isSecret = false;

    #[ORM\Column]
    private bool $enabled = true;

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

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }

    public function setEnvironment(Environment $environment): static
    {
        $this->environment = $environment;

        return $this;
    }

    public function getKeyName(): string
    {
        return $this->keyName;
    }

    public function setKeyName(string $keyName): static
    {
        $this->keyName = $keyName;
        $this->touch();

        return $this;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): static
    {
        $this->value = $value;
        $this->touch();

        return $this;
    }

    public function getEncryptedValue(): ?string
    {
        return $this->encryptedValue;
    }

    public function setEncryptedValue(?string $encryptedValue): static
    {
        $this->encryptedValue = $encryptedValue;
        $this->touch();

        return $this;
    }

    public function isSecret(): bool
    {
        return $this->isSecret;
    }

    public function setIsSecret(bool $isSecret): static
    {
        $this->isSecret = $isSecret;
        $this->touch();

        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;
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
