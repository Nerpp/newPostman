<?php

namespace App\Security\Voter;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\ProjectMemberRepository;
use App\Repository\WorkspaceMemberRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class ProjectVoter extends Voter
{
    public const VIEW = 'PROJECT_VIEW';
    public const MANAGE_MEMBERS = 'PROJECT_MANAGE_MEMBERS';
    public const MANAGE_CONTENT = 'PROJECT_MANAGE_CONTENT';

    public function __construct(
        private readonly WorkspaceMemberRepository $workspaceMemberRepository,
        private readonly ProjectMemberRepository $projectMemberRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Project
            && \in_array($attribute, [self::VIEW, self::MANAGE_MEMBERS, self::MANAGE_CONTENT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Project $project */
        $project = $subject;
        $workspaceMember = $this->workspaceMemberRepository->findOneByWorkspaceAndUser($project->getWorkspace(), $user);

        if (null === $workspaceMember) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true,
            self::MANAGE_MEMBERS, self::MANAGE_CONTENT => $workspaceMember->isAdminLike()
                || ($this->projectMemberRepository->findOneByProjectAndUser($project, $user)?->isManager() ?? false),
            default => false,
        };
    }
}
