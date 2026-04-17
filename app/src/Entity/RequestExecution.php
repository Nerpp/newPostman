<?php

namespace App\Entity;

use App\Repository\RequestExecutionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RequestExecutionRepository::class)]
#[ORM\Index(name: 'idx_request_execution_api_request_executed_at', columns: ['api_request_id', 'executed_at'])]
#[ORM\Index(name: 'idx_request_execution_environment_executed_at', columns: ['environment_id', 'executed_at'])]
class RequestExecution
{
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_BLOCKED = 'blocked';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ApiRequest::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ApiRequest $apiRequest;

    #[ORM\ManyToOne(targetEntity: Environment::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Environment $environment = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $executedBy;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_FAILED;

    #[ORM\Column(length: 10)]
    private string $requestMethod;

    #[ORM\Column(type: 'text', columnDefinition: 'LONGTEXT NOT NULL')]
    private string $requestUrl;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json', columnDefinition: 'JSON NOT NULL')]
    private array $requestSnapshot = [];

    #[ORM\Column(nullable: true)]
    private ?int $responseStatusCode = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $responseHeaders = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $responseBody = null;

    #[ORM\Column(nullable: true)]
    private ?int $responseBodySize = null;

    #[ORM\Column(nullable: true)]
    private ?int $durationMs = null;

    #[ORM\Column(type: 'text', nullable: true, columnDefinition: 'LONGTEXT DEFAULT NULL')]
    private ?string $errorMessage = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true, columnDefinition: 'JSON DEFAULT NULL')]
    private ?array $metadata = null;

    #[ORM\Column]
    private \DateTimeImmutable $executedAt;

    public function __construct()
    {
        $this->executedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getApiRequest(): ApiRequest
    {
        return $this->apiRequest;
    }

    public function setApiRequest(ApiRequest $apiRequest): static
    {
        $this->apiRequest = $apiRequest;

        return $this;
    }

    public function getEnvironment(): ?Environment
    {
        return $this->environment;
    }

    public function setEnvironment(?Environment $environment): static
    {
        $this->environment = $environment;

        return $this;
    }

    public function getExecutedBy(): User
    {
        return $this->executedBy;
    }

    public function setExecutedBy(User $executedBy): static
    {
        $this->executedBy = $executedBy;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getRequestMethod(): string
    {
        return $this->requestMethod;
    }

    public function setRequestMethod(string $requestMethod): static
    {
        $this->requestMethod = $requestMethod;

        return $this;
    }

    public function getRequestUrl(): string
    {
        return $this->requestUrl;
    }

    public function setRequestUrl(string $requestUrl): static
    {
        $this->requestUrl = $requestUrl;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getRequestSnapshot(): array
    {
        return $this->requestSnapshot;
    }

    /** @param array<string, mixed> $requestSnapshot */
    public function setRequestSnapshot(array $requestSnapshot): static
    {
        $this->requestSnapshot = $requestSnapshot;

        return $this;
    }

    public function getResponseStatusCode(): ?int
    {
        return $this->responseStatusCode;
    }

    public function setResponseStatusCode(?int $responseStatusCode): static
    {
        $this->responseStatusCode = $responseStatusCode;

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getResponseHeaders(): ?array
    {
        return $this->responseHeaders;
    }

    /** @param array<string, mixed>|null $responseHeaders */
    public function setResponseHeaders(?array $responseHeaders): static
    {
        $this->responseHeaders = $responseHeaders;

        return $this;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    public function setResponseBody(?string $responseBody): static
    {
        $this->responseBody = $responseBody;

        return $this;
    }

    public function getResponseBodySize(): ?int
    {
        return $this->responseBodySize;
    }

    public function setResponseBodySize(?int $responseBodySize): static
    {
        $this->responseBodySize = $responseBodySize;

        return $this;
    }

    public function getDurationMs(): ?int
    {
        return $this->durationMs;
    }

    public function setDurationMs(?int $durationMs): static
    {
        $this->durationMs = $durationMs;

        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    /** @param array<string, mixed>|null $metadata */
    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function getExecutedAt(): \DateTimeImmutable
    {
        return $this->executedAt;
    }
}
