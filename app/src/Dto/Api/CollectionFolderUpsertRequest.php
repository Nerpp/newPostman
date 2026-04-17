<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class CollectionFolderUpsertRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\Type('integer')]
    public int $sortOrder = 0;

    #[Assert\Positive]
    public ?int $parentId = null;
}
