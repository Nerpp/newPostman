<?php

namespace App\Dto\Api;

use App\Entity\ProjectMember;
use Symfony\Component\Validator\Constraints as Assert;

class AddProjectMemberRequest
{
    #[Assert\NotBlank]
    #[Assert\Type('integer')]
    #[Assert\Positive]
    public ?int $userId = null;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: [ProjectMember::ROLE_MANAGER, ProjectMember::ROLE_MEMBER])]
    public ?string $role = ProjectMember::ROLE_MEMBER;
}
