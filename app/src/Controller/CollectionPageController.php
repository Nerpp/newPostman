<?php

namespace App\Controller;

use App\Entity\ApiRequest;
use App\Entity\CollectionEntity;
use App\Entity\ProjectAuthProfile;
use App\Entity\User;
use App\Repository\ApiRequestRepository;
use App\Repository\ProjectAuthProfileRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\ApiRequestSecretManager;
use App\Service\ApiRequestVersionManager;
use App\Service\AuthConfigurationManager;
use App\Service\WebApiRequestFormMapper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class CollectionPageController extends AbstractController
{
    #[Route('/collections/{id}', name: 'app_collection_show', methods: ['GET', 'POST'])]
    public function show(
        CollectionEntity $collection,
        Request $request,
        #[CurrentUser] User $user,
        ApiRequestRepository $apiRequestRepository,
        WebApiRequestFormMapper $formMapper,
        ApiRequestSecretManager $secretManager,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        ApiRequestVersionManager $versionManager,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $collection->getProject());

        if ($request->isMethod('POST')) {
            $response = $this->handleSubmit(
                $collection,
                $request,
                $user,
                $formMapper,
                $secretManager,
                $authProfileRepository,
                $authConfigurationManager,
                $versionManager,
                $entityManager,
            );
            if ($response instanceof RedirectResponse) {
                return $response;
            }
        }

        return $this->render('collection/show.html.twig', [
            'collection' => $collection,
            'apiRequests' => $apiRequestRepository->findByCollection($collection),
        ]);
    }

    private function handleSubmit(
        CollectionEntity $collection,
        Request $request,
        User $user,
        WebApiRequestFormMapper $formMapper,
        ApiRequestSecretManager $secretManager,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        ApiRequestVersionManager $versionManager,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $collection->getProject());

        $submittedToken = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('collection_action', $submittedToken)) {
            $this->addFlash('collection_error', 'La session de formulaire a expire. Recharge la page puis reessaie.');

            return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
        }

        $intent = (string) $request->request->get('intent', '');
        if ('create_request' !== $intent) {
            $this->addFlash('collection_error', 'Action de collection non prise en charge.');

            return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
        }

        try {
            $mapped = $formMapper->map($request->request->all());
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('collection_error', $exception->getMessage());

            return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
        }

        if ('' === $mapped['name'] || '' === $mapped['url']) {
            $this->addFlash('collection_error', 'Le nom de la requete et l\'URL sont obligatoires.');

            return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
        }

        $preparedAuth = $this->prepareAuthState($collection, $mapped, $authProfileRepository, $authConfigurationManager);
        if ($preparedAuth instanceof RedirectResponse) {
            return $preparedAuth;
        }

        $preparedSecrets = $secretManager->prepareForPersistence($mapped['headers'], $mapped['queryParams'], $mapped['body'], null);

        $apiRequest = (new ApiRequest())
            ->setCollection($collection)
            ->setName($mapped['name'])
            ->setMethod($mapped['method'])
            ->setUrl($mapped['url'])
            ->setDescription($mapped['description'])
            ->setHeaders($preparedSecrets['headers'])
            ->setQueryParams($preparedSecrets['queryParams'])
            ->setBody($preparedSecrets['body'])
            ->setAuthMode($preparedAuth['authMode'])
            ->setAuthProfile($preparedAuth['authProfile'])
            ->setAuthOverrideEncrypted($preparedAuth['authOverrideEncrypted'])
            ->setAuthOverridePreview($preparedAuth['authOverridePreview'])
            ->setAuthConfig($preparedAuth['authConfig'])
            ->setEncryptedSecrets($preparedSecrets['encryptedSecrets'])
            ->setCreatedBy($user)
            ->setUpdatedBy($user);

        $entityManager->persist($apiRequest);
        $versionManager->createVersion($apiRequest, $user);
        $entityManager->flush();

        $this->addFlash('collection_success', sprintf('Requete "%s" creee.', $apiRequest->getName()));

        return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
    }

    /**
     * @param array<string, mixed> $mapped
     * @return array{
     *   authMode: string,
     *   authProfile: ProjectAuthProfile|null,
     *   authOverrideEncrypted: string|null,
     *   authOverridePreview: array<string, mixed>|null,
     *   authConfig: array<string, mixed>|null
     * }|RedirectResponse
     */
    private function prepareAuthState(
        CollectionEntity $collection,
        array $mapped,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
    ): array|RedirectResponse {
        if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $mapped['authMode']) {
            $profileId = $mapped['authProfileId'] ?? null;
            $profile = null !== $profileId ? $authProfileRepository->find($profileId) : null;
            if (!$profile instanceof ProjectAuthProfile || $profile->getProject()->getId() !== $collection->getProject()->getId()) {
                $this->addFlash('collection_error', 'Le profil d\'authentification doit appartenir au meme projet.');

                return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
            }

            return [
                'authMode' => ApiRequest::AUTH_MODE_PROJECT_PROFILE,
                'authProfile' => $profile,
                'authOverrideEncrypted' => null,
                'authOverridePreview' => null,
                'authConfig' => null,
            ];
        }

        if (ApiRequest::AUTH_MODE_INLINE === $mapped['authMode']) {
            try {
                $config = $authConfigurationManager->completeConfig($mapped['authOverride'], null, 'authOverride');
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('collection_error', $exception->getMessage());

                return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
            }

            if (null === $config) {
                $this->addFlash('collection_error', 'L\'authentification inline est incomplete.');

                return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
            }

            $prepared = $authConfigurationManager->prepareForStorage($config);

            return [
                'authMode' => ApiRequest::AUTH_MODE_INLINE,
                'authProfile' => null,
                'authOverrideEncrypted' => $prepared['encrypted'],
                'authOverridePreview' => $prepared['preview'],
                'authConfig' => $prepared['preview'],
            ];
        }

        return [
            'authMode' => ApiRequest::AUTH_MODE_NONE,
            'authProfile' => null,
            'authOverrideEncrypted' => null,
            'authOverridePreview' => null,
            'authConfig' => null,
        ];
    }
}
