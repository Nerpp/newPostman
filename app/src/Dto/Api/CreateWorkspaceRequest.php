<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class CreateWorkspaceRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;
}
