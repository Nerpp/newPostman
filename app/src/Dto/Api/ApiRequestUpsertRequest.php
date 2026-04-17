<?php

namespace App\Dto\Api;

use App\Entity\ApiRequest;
use Symfony\Component\Validator\Constraints as Assert;

class ApiRequestUpsertRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: [ApiRequest::class, 'allowedMethods'])]
    public ?string $method = null;

    #[Assert\NotBlank]
    #[Assert\Url(requireTld: false)]
    public ?string $url = null;

    #[Assert\Length(max: 10000)]
    public ?string $description = null;

    #[Assert\Type('array')]
    public array $headers = [];

    #[Assert\Type('array')]
    public array $queryParams = [];

    #[Assert\Type('array')]
    public ?array $body = null;

    #[Assert\Type('array')]
    public ?array $authConfig = null;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: [ApiRequest::class, 'allowedAuthModes'])]
    public ?string $authMode = ApiRequest::AUTH_MODE_NONE;

    #[Assert\Positive]
    public ?int $authProfileId = null;

    #[Assert\Type('array')]
    public ?array $authOverride = null;

    #[Assert\Positive]
    public ?int $folderId = null;
}
