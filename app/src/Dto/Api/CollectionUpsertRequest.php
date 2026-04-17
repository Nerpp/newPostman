<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class CollectionUpsertRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\Length(max: 5000)]
    public ?string $description = null;

    #[Assert\Type('integer')]
    public int $sortOrder = 0;
}
