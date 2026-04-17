<?php

namespace App\Service;

use App\Entity\ApiRequest;
use App\Entity\ProjectAuthProfile;

class AuthProfileResolver
{
    public function __construct(
        private readonly AuthConfigurationManager $authConfigurationManager,
        private readonly ApiRequestSecretManager $apiRequestSecretManager,
    ) {
    }

    /**
     * @return array{
     *   mode: string,
     *   type: string,
     *   config: array<string, mixed>|null,
     *   preview: array<string, mixed>|null,
     *   profileId: int|null,
     *   profileName: string|null
     * }
     */
    public function resolve(ApiRequest $apiRequest): array
    {
        $project = $apiRequest->getCollection()->getProject();
        $mode = $this->resolveMode($apiRequest);

        if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $mode) {
            $profile = $apiRequest->getAuthProfile();
            if (!$profile instanceof ProjectAuthProfile) {
                throw new \InvalidArgumentException('The selected auth profile is missing.');
            }

            if ($profile->getProject()->getId() !== $project->getId()) {
                throw new \InvalidArgumentException('The selected auth profile must belong to the same project.');
            }

            $config = $this->authConfigurationManager->decrypt($profile->getConfigEncrypted());
            if (null === $config) {
                throw new \InvalidArgumentException('The selected auth profile is incomplete.');
            }

            return [
                'mode' => ApiRequest::AUTH_MODE_PROJECT_PROFILE,
                'type' => (string) $config['type'],
                'config' => $config,
                'preview' => $profile->getConfigPreview(),
                'profileId' => $profile->getId(),
                'profileName' => $profile->getName(),
            ];
        }

        if (ApiRequest::AUTH_MODE_INLINE === $mode) {
            $config = $this->authConfigurationManager->decrypt($apiRequest->getAuthOverrideEncrypted());
            if (null === $config) {
                $legacy = $this->legacyInlineConfig($apiRequest);
                if (null === $legacy) {
                    throw new \InvalidArgumentException('The inline auth configuration is incomplete.');
                }

                $config = $legacy;
            }

            return [
                'mode' => ApiRequest::AUTH_MODE_INLINE,
                'type' => (string) $config['type'],
                'config' => $config,
                'preview' => $apiRequest->getAuthOverridePreview() ?? $this->authConfigurationManager->buildPreview($config),
                'profileId' => null,
                'profileName' => null,
            ];
        }

        return [
            'mode' => ApiRequest::AUTH_MODE_NONE,
            'type' => 'none',
            'config' => null,
            'preview' => null,
            'profileId' => null,
            'profileName' => null,
        ];
    }

    private function resolveMode(ApiRequest $apiRequest): string
    {
        $mode = strtolower(trim($apiRequest->getAuthMode() ?: ApiRequest::AUTH_MODE_NONE));

        if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $mode && $apiRequest->getAuthProfile() instanceof ProjectAuthProfile) {
            return ApiRequest::AUTH_MODE_PROJECT_PROFILE;
        }

        if (ApiRequest::AUTH_MODE_INLINE === $mode && (null !== $apiRequest->getAuthOverrideEncrypted() || null !== $apiRequest->getAuthOverridePreview())) {
            return ApiRequest::AUTH_MODE_INLINE;
        }

        return null !== $this->legacyInlineConfig($apiRequest)
            ? ApiRequest::AUTH_MODE_INLINE
            : ApiRequest::AUTH_MODE_NONE;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function legacyInlineConfig(ApiRequest $apiRequest): ?array
    {
        $legacy = $this->apiRequestSecretManager->reveal($apiRequest)['authConfig'] ?? null;
        if (!\is_array($legacy) || [] === $legacy) {
            return null;
        }

        return $this->authConfigurationManager->completeConfig(
            $this->authConfigurationManager->normalizeInlineConfig($legacy, 'authConfig'),
            null,
            'authConfig'
        );
    }
}
