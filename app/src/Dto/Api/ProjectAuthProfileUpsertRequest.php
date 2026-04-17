<?php

namespace App\Dto\Api;

use App\Entity\ProjectAuthProfile;
use Symfony\Component\Validator\Constraints as Assert;

class ProjectAuthProfileUpsertRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: [ProjectAuthProfile::class, 'allowedTypes'])]
    public ?string $type = null;

    #[Assert\Length(max: 10000)]
    public ?string $description = null;

    #[Assert\Type('array')]
    public ?array $config = null;
}
