<?php

namespace App\Dto\Api;

use App\Entity\WorkspaceMember;
use Symfony\Component\Validator\Constraints as Assert;

class CreateWorkspaceInvitationRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: [WorkspaceMember::ROLE_ADMIN, WorkspaceMember::ROLE_MEMBER])]
    public ?string $role = WorkspaceMember::ROLE_MEMBER;

    /** @var array<int, int> */
    #[Assert\Type('array')]
    #[Assert\All([
        new Assert\Type('integer'),
        new Assert\Positive(),
    ])]
    public array $projectIds = [];
}
