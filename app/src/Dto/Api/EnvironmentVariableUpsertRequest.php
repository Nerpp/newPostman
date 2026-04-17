<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class EnvironmentVariableUpsertRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Assert\Regex('/^[A-Z0-9_]+$/')]
    public ?string $keyName = null;

    #[Assert\Length(max: 20000)]
    public ?string $value = null;

    #[Assert\Type('bool')]
    public bool $isSecret = false;

    #[Assert\Type('bool')]
    public bool $enabled = true;
}
