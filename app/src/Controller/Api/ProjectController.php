<?php

namespace App\Controller\Api;

use App\Dto\Api\AddProjectMemberRequest;
use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Repository\ProjectMemberRepository;
use App\Repository\UserRepository;
use App\Repository\WorkspaceMemberRepository;
use App\Security\Voter\ProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/projects')]
class ProjectController extends ApiController
{
    #[Route('/{id}', name: 'api_project_show', methods: ['GET'])]
    public function show(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        return $this->successResponse($this->serializeProject($project));
    }

    #[Route('/{id}/members', name: 'api_project_members', methods: ['GET'])]
    public function members(Project $project, ProjectMemberRepository $projectMemberRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        $items = array_map(static fn (ProjectMember $member): array => [
            'id' => $member->getId(),
            'userId' => $member->getUser()->getId(),
            'email' => $member->getUser()->getEmail(),
            'role' => $member->getRole(),
            'joinedAt' => $member->getJoinedAt()->format(\DATE_ATOM),
        ], $projectMemberRepository->findByProject($project));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/{id}/members', name: 'api_project_member_add', methods: ['POST'])]
    public function addMember(
        Project $project,
        Request $request,
        ValidatorInterface $validator,
        UserRepository $userRepository,
        WorkspaceMemberRepository $workspaceMemberRepository,
        ProjectMemberRepository $projectMemberRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_MEMBERS, $project);

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new AddProjectMemberRequest();
        $dto->userId = isset($payload['userId']) ? (int) $payload['userId'] : null;
        $dto->role = isset($payload['role']) ? (string) $payload['role'] : ProjectMember::ROLE_MEMBER;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $user = $userRepository->find($dto->userId);
        if (!$user instanceof User) {
            return $this->badRequest('User not found.');
        }

        if (null === $workspaceMemberRepository->findOneByWorkspaceAndUser($project->getWorkspace(), $user)) {
            return $this->badRequest('User must already be a workspace member.');
        }

        $projectMember = $projectMemberRepository->findOneByProjectAndUser($project, $user);
        if ($projectMember instanceof ProjectMember) {
            $projectMember->setRole((string) $dto->role);
        } else {
            $projectMember = (new ProjectMember())
                ->setProject($project)
                ->setUser($user)
                ->setRole((string) $dto->role);
            $entityManager->persist($projectMember);
        }

        $entityManager->flush();

        return $this->successResponse([
            'id' => $projectMember->getId(),
            'projectId' => $project->getId(),
            'userId' => $user->getId(),
            'email' => $user->getEmail(),
            'role' => $projectMember->getRole(),
            'joinedAt' => $projectMember->getJoinedAt()->format(\DATE_ATOM),
        ], Response::HTTP_CREATED);
    }

    /** @return array<string, mixed> */
    private function serializeProject(Project $project): array
    {
        return [
            'id' => $project->getId(),
            'workspaceId' => $project->getWorkspace()->getId(),
            'name' => $project->getName(),
            'description' => $project->getDescription(),
            'createdBy' => $project->getCreatedBy()->getId(),
            'createdAt' => $project->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
