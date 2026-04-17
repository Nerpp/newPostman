<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Repository\ProjectRepository;
use App\Repository\WorkspaceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        #[CurrentUser] User $user,
        WorkspaceRepository $workspaceRepository,
        ProjectRepository $projectRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($request->isMethod('POST')) {
            $response = $this->handleDashboardSubmit($request, $user, $workspaceRepository, $entityManager);
            if ($response instanceof RedirectResponse) {
                return $response;
            }
        }

        $workspaces = $workspaceRepository->findByUser($user);
        $dashboardWorkspaces = [];
        $projectCount = 0;

        foreach ($workspaces as $workspace) {
            $projects = $projectRepository->findByWorkspace($workspace);
            $projectCount += \count($projects);
            $dashboardWorkspaces[] = [
                'id' => $workspace->getId(),
                'name' => $workspace->getName(),
                'projects' => array_map(static fn (Project $project): array => [
                    'id' => $project->getId(),
                    'name' => $project->getName(),
                    'description' => $project->getDescription(),
                    'createdAt' => $project->getCreatedAt(),
                ], $projects),
            ];
        }

        return $this->render('home/index.html.twig', [
            'user' => $user,
            'workspaces' => $dashboardWorkspaces,
            'projectCount' => $projectCount,
            'workspaceCount' => \count($dashboardWorkspaces),
        ]);
    }

    private function handleDashboardSubmit(
        Request $request,
        User $user,
        WorkspaceRepository $workspaceRepository,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $submittedToken = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('dashboard_action', $submittedToken)) {
            $this->addFlash('dashboard_error', 'La session de formulaire a expire. Recharge la page puis reessaie.');

            return $this->redirectToRoute('app_home');
        }

        $intent = (string) $request->request->get('intent', '');

        if ('create_workspace_project' === $intent) {
            $workspaceName = trim((string) $request->request->get('workspace_name', ''));
            $projectName = trim((string) $request->request->get('project_name', ''));

            if ('' === $workspaceName || '' === $projectName) {
                $this->addFlash('dashboard_error', 'Renseigne un nom de workspace et un nom de projet.');

                return $this->redirectToRoute('app_home');
            }

            $workspace = (new Workspace())
                ->setName($workspaceName)
                ->setOwner($user);

            $workspaceMember = (new WorkspaceMember())
                ->setWorkspace($workspace)
                ->setUser($user)
                ->setRole(WorkspaceMember::ROLE_OWNER);

            $project = (new Project())
                ->setWorkspace($workspace)
                ->setName($projectName)
                ->setCreatedBy($user);

            $projectMember = (new ProjectMember())
                ->setProject($project)
                ->setUser($user)
                ->setRole(ProjectMember::ROLE_MANAGER);

            $entityManager->persist($workspace);
            $entityManager->persist($workspaceMember);
            $entityManager->persist($project);
            $entityManager->persist($projectMember);
            $entityManager->flush();

            $this->addFlash('dashboard_success', sprintf('Projet "%s" cree dans le workspace "%s".', $projectName, $workspaceName));

            return $this->redirectToRoute('app_home');
        }

        if ('create_project' === $intent) {
            $workspaceId = (int) $request->request->get('workspace_id', 0);
            $projectName = trim((string) $request->request->get('project_name', ''));

            if ($workspaceId <= 0 || '' === $projectName) {
                $this->addFlash('dashboard_error', 'Selectionne un workspace et saisis un nom de projet.');

                return $this->redirectToRoute('app_home');
            }

            $workspace = null;
            foreach ($workspaceRepository->findByUser($user) as $candidate) {
                if ($candidate->getId() === $workspaceId) {
                    $workspace = $candidate;
                    break;
                }
            }

            if (!$workspace instanceof Workspace) {
                $this->addFlash('dashboard_error', 'Workspace introuvable ou inaccessible.');

                return $this->redirectToRoute('app_home');
            }

            $project = (new Project())
                ->setWorkspace($workspace)
                ->setName($projectName)
                ->setCreatedBy($user);

            $projectMember = (new ProjectMember())
                ->setProject($project)
                ->setUser($user)
                ->setRole(ProjectMember::ROLE_MANAGER);

            $entityManager->persist($project);
            $entityManager->persist($projectMember);
            $entityManager->flush();

            $this->addFlash('dashboard_success', sprintf('Projet "%s" cree.', $projectName));

            return $this->redirectToRoute('app_home');
        }

        $this->addFlash('dashboard_error', 'Action de dashboard non prise en charge.');

        return $this->redirectToRoute('app_home');
    }
}
