<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Repository\WorkspaceMemberRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class WorkspaceVoter extends Voter
{
    public const VIEW = 'WORKSPACE_VIEW';
    public const MANAGE = 'WORKSPACE_MANAGE';
    public const INVITE = 'WORKSPACE_INVITE';
    public const CREATE_PROJECT = 'WORKSPACE_CREATE_PROJECT';

    public function __construct(
        private readonly WorkspaceMemberRepository $workspaceMemberRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Workspace
            && \in_array($attribute, [self::VIEW, self::MANAGE, self::INVITE, self::CREATE_PROJECT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Workspace $workspace */
        $workspace = $subject;
        $member = $this->workspaceMemberRepository->findOneByWorkspaceAndUser($workspace, $user);

        if (null === $member) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true,
            self::MANAGE, self::INVITE, self::CREATE_PROJECT => $member->isAdminLike(),
            default => false,
        };
    }
}
