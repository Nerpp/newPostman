<?php

namespace App\Entity;

use App\Repository\ApiRequestRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ApiRequestRepository::class)]
#[ORM\Index(name: 'idx_api_request_collection_updated_at', columns: ['collection_id', 'updated_at'])]
#[ORM\Index(name: 'idx_api_request_folder_updated_at', columns: ['folder_id', 'updated_at'])]
#[ORM\Index(name: 'idx_api_request_auth_profile', columns: ['auth_profile_id'])]
class ApiRequest
{
    public const METHOD_GET = 'GET';
    public const METHOD_POST = 'POST';
    public const METHOD_PUT = 'PUT';
    public const METHOD_PATCH = 'PATCH';
    public const METHOD_DELETE = 'DELETE';
    public const METHOD_HEAD = 'HEAD';
    public const METHOD_OPTIONS = 'OPTIONS';

    public const AUTH_MODE_NONE = 'none';
    public const AUTH_MODE_PROJECT_PROFILE = 'project_profile';
    public const AUTH_MODE_INLINE = 'inline';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CollectionEntity::class, inversedBy: 'apiRequests')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CollectionEntity $collection;

    #[ORM\ManyToOne(targetEntity: CollectionFolder::class, inversedBy: 'apiRequests')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CollectionFolder $folder = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 10)]
    private string $method = self::METHOD_GET;

    #[ORM\Column(type: 'text', columnDefinition: 'LONGTEXT NOT NULL')]
    private string $url;

    /** @var array<int, array<string, mixed>> */
    #[ORM\Column(type: 'json', columnDefinition: 'JSON NOT NULL')]
    private array $headers = [];

    /** @var array<int, array<string, mixed>> */
    #[ORM\Column(name: 'query_params', type: 'json', columnDefinition: 'JSON NOT NULL')]
    private array $queryParams = [];

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $body = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(name: 'auth_config', type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $authConfig = null;

    #[ORM\Column(length: 32, options: ['default' => self::AUTH_MODE_NONE])]
    private string $authMode = self::AUTH_MODE_NONE;

    #[ORM\ManyToOne(targetEntity: ProjectAuthProfile::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?ProjectAuthProfile $authProfile = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $authOverrideEncrypted = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $authOverridePreview = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $encryptedSecrets = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $createdBy;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $updatedBy;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, ApiRequestVersion> */
    #[ORM\OneToMany(mappedBy: 'apiRequest', targetEntity: ApiRequestVersion::class, orphanRemoval: true)]
    private Collection $versions;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->versions = new ArrayCollection();
    }

    public static function allowedMethods(): array
    {
        return [
            self::METHOD_GET,
            self::METHOD_POST,
            self::METHOD_PUT,
            self::METHOD_PATCH,
            self::METHOD_DELETE,
            self::METHOD_HEAD,
            self::METHOD_OPTIONS,
        ];
    }

    public static function allowedAuthModes(): array
    {
        return [
            self::AUTH_MODE_NONE,
            self::AUTH_MODE_PROJECT_PROFILE,
            self::AUTH_MODE_INLINE,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCollection(): CollectionEntity
    {
        return $this->collection;
    }

    public function setCollection(CollectionEntity $collection): static
    {
        $this->collection = $collection;

        return $this;
    }

    public function getFolder(): ?CollectionFolder
    {
        return $this->folder;
    }

    public function setFolder(?CollectionFolder $folder): static
    {
        $this->folder = $folder;
        $this->touch();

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

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $this->method = strtoupper($method);
        $this->touch();

        return $this;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;
        $this->touch();

        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /** @param array<int, array<string, mixed>> $headers */
    public function setHeaders(array $headers): static
    {
        $this->headers = $headers;
        $this->touch();

        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    /** @param array<int, array<string, mixed>> $queryParams */
    public function setQueryParams(array $queryParams): static
    {
        $this->queryParams = $queryParams;
        $this->touch();

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getBody(): ?array
    {
        return $this->body;
    }

    /** @param array<string, mixed>|null $body */
    public function setBody(?array $body): static
    {
        $this->body = $body;
        $this->touch();

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getAuthConfig(): ?array
    {
        return $this->authConfig;
    }

    /** @param array<string, mixed>|null $authConfig */
    public function setAuthConfig(?array $authConfig): static
    {
        $this->authConfig = $authConfig;
        $this->touch();

        return $this;
    }

    public function getAuthMode(): string
    {
        return $this->authMode;
    }

    public function setAuthMode(string $authMode): static
    {
        $this->authMode = $authMode;
        $this->touch();

        return $this;
    }

    public function getAuthProfile(): ?ProjectAuthProfile
    {
        return $this->authProfile;
    }

    public function setAuthProfile(?ProjectAuthProfile $authProfile): static
    {
        $this->authProfile = $authProfile;
        $this->touch();

        return $this;
    }

    public function getAuthOverrideEncrypted(): ?string
    {
        return $this->authOverrideEncrypted;
    }

    public function setAuthOverrideEncrypted(?string $authOverrideEncrypted): static
    {
        $this->authOverrideEncrypted = $authOverrideEncrypted;
        $this->touch();

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getAuthOverridePreview(): ?array
    {
        return $this->authOverridePreview;
    }

    /** @param array<string, mixed>|null $authOverridePreview */
    public function setAuthOverridePreview(?array $authOverridePreview): static
    {
        $this->authOverridePreview = $authOverridePreview;
        $this->touch();

        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function getQueryParameters(): array
    {
        return $this->getQueryParams();
    }

    /** @param array<int, array<string, mixed>> $queryParameters */
    public function setQueryParameters(array $queryParameters): static
    {
        return $this->setQueryParams($queryParameters);
    }

    /** @return array<string, mixed>|null */
    public function getAuth(): ?array
    {
        return $this->getAuthConfig();
    }

    /** @param array<string, mixed>|null $auth */
    public function setAuth(?array $auth): static
    {
        return $this->setAuthConfig($auth);
    }

    public function getEncryptedSecrets(): ?string
    {
        return $this->encryptedSecrets;
    }

    public function setEncryptedSecrets(?string $encryptedSecrets): static
    {
        $this->encryptedSecrets = $encryptedSecrets;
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

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getUpdatedBy(): User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(User $updatedBy): static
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

    /** @return Collection<int, ApiRequestVersion> */
    public function getVersions(): Collection
    {
        return $this->versions;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }
}
