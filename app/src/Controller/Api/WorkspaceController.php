<?php

namespace App\Controller\Api;

use App\Dto\Api\CreateProjectRequest;
use App\Dto\Api\CreateWorkspaceInvitationRequest;
use App\Dto\Api\CreateWorkspaceRequest;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceInvitation;
use App\Entity\WorkspaceInvitationProject;
use App\Entity\WorkspaceMember;
use App\Repository\ProjectRepository;
use App\Repository\WorkspaceInvitationRepository;
use App\Repository\WorkspaceMemberRepository;
use App\Repository\WorkspaceRepository;
use App\Security\Voter\WorkspaceVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/workspaces')]
class WorkspaceController extends ApiController
{
    #[Route('', name: 'api_workspace_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, WorkspaceRepository $workspaceRepository, WorkspaceMemberRepository $workspaceMemberRepository): JsonResponse
    {
        $items = [];
        foreach ($workspaceRepository->findByUser($user) as $workspace) {
            $membership = $workspaceMemberRepository->findOneByWorkspaceAndUser($workspace, $user);
            $items[] = [
                'id' => $workspace->getId(),
                'name' => $workspace->getName(),
                'ownerId' => $workspace->getOwner()->getId(),
                'membershipRole' => $membership?->getRole(),
                'createdAt' => $workspace->getCreatedAt()->format(\DATE_ATOM),
            ];
        }

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('', name: 'api_workspace_create', methods: ['POST'])]
    public function create(
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CreateWorkspaceRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : null;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $workspace = (new Workspace())
            ->setName((string) $dto->name)
            ->setOwner($user);

        $member = (new WorkspaceMember())
            ->setWorkspace($workspace)
            ->setUser($user)
            ->setRole(WorkspaceMember::ROLE_OWNER);

        $entityManager->persist($workspace);
        $entityManager->persist($member);
        $entityManager->flush();

        return $this->successResponse($this->serializeWorkspace($workspace, $member->getRole()), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_workspace_show', methods: ['GET'])]
    public function show(Workspace $workspace, #[CurrentUser] User $user, WorkspaceMemberRepository $workspaceMemberRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);
        $membership = $workspaceMemberRepository->findOneByWorkspaceAndUser($workspace, $user);

        return $this->successResponse([
            ...$this->serializeWorkspace($workspace, $membership?->getRole()),
            'memberCount' => $workspace->getMembers()->count(),
            'projectCount' => $workspace->getProjects()->count(),
            'invitationCount' => $workspace->getInvitations()->count(),
        ]);
    }

    #[Route('/{id}/members', name: 'api_workspace_members', methods: ['GET'])]
    public function members(Workspace $workspace, WorkspaceMemberRepository $workspaceMemberRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        $items = array_map(static fn (WorkspaceMember $member): array => [
            'id' => $member->getId(),
            'userId' => $member->getUser()->getId(),
            'email' => $member->getUser()->getEmail(),
            'role' => $member->getRole(),
            'joinedAt' => $member->getJoinedAt()->format(\DATE_ATOM),
        ], $workspaceMemberRepository->findByWorkspace($workspace));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/{id}/projects', name: 'api_workspace_projects', methods: ['GET'])]
    public function projects(Workspace $workspace, ProjectRepository $projectRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        $items = array_map([$this, 'serializeProject'], $projectRepository->findByWorkspace($workspace));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/{id}/projects', name: 'api_workspace_project_create', methods: ['POST'])]
    public function createProject(
        Workspace $workspace,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::CREATE_PROJECT, $workspace);

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CreateProjectRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : null;
        $dto->description = isset($payload['description']) ? trim((string) $payload['description']) : null;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName((string) $dto->name)
            ->setDescription($dto->description ?: null)
            ->setCreatedBy($user);

        $projectMember = (new \App\Entity\ProjectMember())
            ->setProject($project)
            ->setUser($user)
            ->setRole(\App\Entity\ProjectMember::ROLE_MANAGER);

        $entityManager->persist($project);
        $entityManager->persist($projectMember);
        $entityManager->flush();

        return $this->successResponse($this->serializeProject($project), Response::HTTP_CREATED);
    }

    #[Route('/{id}/invitations', name: 'api_workspace_invitations', methods: ['GET'])]
    public function invitations(Workspace $workspace, WorkspaceInvitationRepository $workspaceInvitationRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        $items = array_map([$this, 'serializeInvitation'], $workspaceInvitationRepository->findByWorkspace($workspace));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/{id}/invitations', name: 'api_workspace_invitation_create', methods: ['POST'])]
    public function createInvitation(
        Workspace $workspace,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        ProjectRepository $projectRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::INVITE, $workspace);

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CreateWorkspaceInvitationRequest();
        $dto->email = isset($payload['email']) ? trim((string) $payload['email']) : null;
        $dto->role = isset($payload['role']) ? (string) $payload['role'] : WorkspaceMember::ROLE_MEMBER;
        $dto->projectIds = array_values(array_map(static fn (mixed $value): int => (int) $value, (array) ($payload['projectIds'] ?? [])));

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $projects = [];
        foreach ($dto->projectIds as $projectId) {
            $project = $projectRepository->find($projectId);
            if (!$project instanceof Project || $project->getWorkspace()->getId() !== $workspace->getId()) {
                return $this->badRequest(sprintf('Project %d does not belong to workspace %d.', $projectId, $workspace->getId()));
            }
            $projects[] = $project;
        }

        $invitation = (new WorkspaceInvitation())
            ->setWorkspace($workspace)
            ->setInvitedBy($user)
            ->setEmail((string) $dto->email)
            ->setRole((string) $dto->role)
            ->setStatus(WorkspaceInvitation::STATUS_PENDING)
            ->setToken(bin2hex(random_bytes(32)));

        $entityManager->persist($invitation);

        foreach ($projects as $project) {
            $pivot = (new WorkspaceInvitationProject())
                ->setWorkspaceInvitation($invitation)
                ->setProject($project);
            $invitation->getWorkspaceInvitationProjects()->add($pivot);
            $entityManager->persist($pivot);
        }

        $entityManager->flush();

        return $this->successResponse($this->serializeInvitation($invitation), Response::HTTP_CREATED);
    }

    /** @return array<string, mixed> */
    private function serializeWorkspace(Workspace $workspace, ?string $membershipRole): array
    {
        return [
            'id' => $workspace->getId(),
            'name' => $workspace->getName(),
            'ownerId' => $workspace->getOwner()->getId(),
            'membershipRole' => $membershipRole,
            'createdAt' => $workspace->getCreatedAt()->format(\DATE_ATOM),
        ];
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

    /** @return array<string, mixed> */
    private function serializeInvitation(WorkspaceInvitation $invitation): array
    {
        $projectIds = [];
        foreach ($invitation->getWorkspaceInvitationProjects() as $link) {
            $projectIds[] = $link->getProject()->getId();
        }

        return [
            'id' => $invitation->getId(),
            'workspaceId' => $invitation->getWorkspace()->getId(),
            'email' => $invitation->getEmail(),
            'role' => $invitation->getRole(),
            'status' => $invitation->getStatus(),
            'token' => $invitation->getToken(),
            'projectIds' => $projectIds,
            'createdAt' => $invitation->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
