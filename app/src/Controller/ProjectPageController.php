<?php

namespace App\Controller;

use App\Entity\CollectionEntity;
use App\Entity\Project;
use App\Entity\ProjectAuthProfile;
use App\Entity\User;
use App\Repository\CollectionEntityRepository;
use App\Repository\ProjectAuthProfileRepository;
use App\Repository\ProjectMemberRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\AuthConfigurationManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ProjectPageController extends AbstractController
{
    #[Route('/projects/{id}', name: 'app_project_show', methods: ['GET', 'POST'])]
    public function show(
        Project $project,
        Request $request,
        #[CurrentUser] User $user,
        CollectionEntityRepository $collectionRepository,
        ProjectAuthProfileRepository $authProfileRepository,
        ProjectMemberRepository $projectMemberRepository,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        if ($request->isMethod('POST')) {
            $response = $this->handleSubmit(
                $project,
                $request,
                $user,
                $authProfileRepository,
                $authConfigurationManager,
                $entityManager,
            );
            if ($response instanceof RedirectResponse) {
                return $response;
            }
        }

        $collections = $collectionRepository->findByProject($project);
        $authProfiles = $authProfileRepository->findByProject($project);
        $members = $projectMemberRepository->findByProject($project);

        return $this->render('project/show.html.twig', [
            'project' => $project,
            'user' => $user,
            'collections' => $collections,
            'authProfiles' => $authProfiles,
            'members' => $members,
        ]);
    }

    private function handleSubmit(
        Project $project,
        Request $request,
        User $user,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        if (!$this->denyIfCannotManageContent($project)) {
            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $submittedToken = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('project_action', $submittedToken)) {
            $this->addFlash('project_error', 'La session de formulaire a expire. Recharge la page puis reessaie.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $intent = (string) $request->request->get('intent', '');
        if ('create_collection' === $intent) {
            return $this->handleCreateCollection($project, $request, $entityManager);
        }

        if ('create_auth_profile' === $intent) {
            return $this->handleCreateAuthProfile($project, $request, $user, $authConfigurationManager, $entityManager);
        }

        if ('update_auth_profile' === $intent) {
            return $this->handleUpdateAuthProfile($project, $request, $user, $authProfileRepository, $authConfigurationManager, $entityManager);
        }

        if ('delete_auth_profile' === $intent) {
            return $this->handleDeleteAuthProfile($project, $request, $authProfileRepository, $entityManager);
        }

        $this->addFlash('project_error', 'Action de projet non prise en charge.');

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    private function handleCreateCollection(
        Project $project,
        Request $request,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $name = trim((string) $request->request->get('name', ''));
        $description = trim((string) $request->request->get('description', ''));

        if ('' === $name) {
            $this->addFlash('project_error', 'Le nom de la collection est obligatoire.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $collection = (new CollectionEntity())
            ->setProject($project)
            ->setName($name)
            ->setDescription('' !== $description ? $description : null)
            ->setSortOrder(\count($project->getCollections()));

        $entityManager->persist($collection);
        $entityManager->flush();

        $this->addFlash('project_success', sprintf('Collection "%s" creee.', $name));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    private function handleCreateAuthProfile(
        Project $project,
        Request $request,
        User $user,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $name = trim((string) $request->request->get('profile_name', ''));
        $description = trim((string) $request->request->get('profile_description', ''));

        if ('' === $name) {
            $this->addFlash('project_error', 'Le nom du profil d\'authentification est obligatoire.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        try {
            $config = $authConfigurationManager->completeConfig($this->extractAuthConfigPayload($request, $authConfigurationManager), null, 'config');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('project_error', $exception->getMessage());

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        if (null === $config) {
            $this->addFlash('project_error', 'La configuration d\'authentification est incomplete.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $prepared = $authConfigurationManager->prepareForStorage($config);

        $profile = (new ProjectAuthProfile())
            ->setProject($project)
            ->setName($name)
            ->setType((string) $config['type'])
            ->setDescription('' !== $description ? $description : null)
            ->setConfigEncrypted((string) $prepared['encrypted'])
            ->setConfigPreview($prepared['preview'])
            ->setCreatedBy($user)
            ->setUpdatedBy($user);

        $entityManager->persist($profile);
        $entityManager->flush();

        $this->addFlash('project_success', sprintf('Profil d\'authentification "%s" cree.', $name));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    private function handleUpdateAuthProfile(
        Project $project,
        Request $request,
        User $user,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $profileId = (int) $request->request->get('profile_id', 0);
        $profile = $authProfileRepository->find($profileId);

        if (!$profile instanceof ProjectAuthProfile || $profile->getProject()->getId() !== $project->getId()) {
            $this->addFlash('project_error', 'Profil d\'authentification introuvable.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $name = trim((string) $request->request->get('profile_name', ''));
        $description = trim((string) $request->request->get('profile_description', ''));
        if ('' === $name) {
            $this->addFlash('project_error', 'Le nom du profil d\'authentification est obligatoire.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        try {
            $existingConfig = $authConfigurationManager->decrypt($profile->getConfigEncrypted());
            $config = $authConfigurationManager->completeConfig(
                $this->extractAuthConfigPayload($request, $authConfigurationManager),
                $existingConfig,
                'config',
            );
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('project_error', $exception->getMessage());

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        if (null === $config) {
            $this->addFlash('project_error', 'La configuration d\'authentification est incomplete.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $prepared = $authConfigurationManager->prepareForStorage($config);

        $profile
            ->setName($name)
            ->setType((string) $config['type'])
            ->setDescription('' !== $description ? $description : null)
            ->setConfigEncrypted((string) $prepared['encrypted'])
            ->setConfigPreview($prepared['preview'])
            ->setUpdatedBy($user);

        $entityManager->flush();

        $this->addFlash('project_success', sprintf('Profil "%s" mis a jour.', $name));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    private function handleDeleteAuthProfile(
        Project $project,
        Request $request,
        ProjectAuthProfileRepository $authProfileRepository,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $profileId = (int) $request->request->get('profile_id', 0);
        $profile = $authProfileRepository->find($profileId);

        if (!$profile instanceof ProjectAuthProfile || $profile->getProject()->getId() !== $project->getId()) {
            $this->addFlash('project_error', 'Profil d\'authentification introuvable.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $label = $profile->getName();
        $entityManager->remove($profile);
        $entityManager->flush();

        $this->addFlash('project_success', sprintf('Profil "%s" supprime.', $label));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractAuthConfigPayload(Request $request, AuthConfigurationManager $authConfigurationManager): ?array
    {
        $type = strtolower(trim((string) $request->request->get('profile_type', 'bearer')));

        return $authConfigurationManager->normalizeReusableConfig(match ($type) {
            ProjectAuthProfile::TYPE_BASIC => [
                'type' => ProjectAuthProfile::TYPE_BASIC,
                'username' => (string) $request->request->get('profile_username', ''),
                'password' => (string) $request->request->get('profile_password', ''),
            ],
            ProjectAuthProfile::TYPE_API_KEY => [
                'type' => ProjectAuthProfile::TYPE_API_KEY,
                'placement' => strtolower(trim((string) $request->request->get('profile_api_key_placement', 'header'))),
                'name' => (string) $request->request->get('profile_api_key_name', ''),
                'value' => (string) $request->request->get('profile_api_key_value', ''),
            ],
            default => [
                'type' => ProjectAuthProfile::TYPE_BEARER,
                'token' => (string) $request->request->get('profile_token', ''),
            ],
        }, 'config');
    }

    private function denyIfCannotManageContent(Project $project): bool
    {
        if (!$this->isGranted(ProjectVoter::MANAGE_CONTENT, $project)) {
            $this->addFlash('project_error', 'Tu ne peux pas modifier ce projet.');

            return false;
        }

        return true;
    }
}
