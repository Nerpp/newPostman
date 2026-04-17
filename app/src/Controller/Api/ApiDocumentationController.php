<?php

namespace App\Controller\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ApiDocumentationController extends ApiController
{
    #[Route('/api/docs', name: 'api_docs', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->successResponse([
            'responseEnvelope' => [
                'success' => ['data' => ['...'], 'meta' => ['count' => 1]],
                'error' => ['error' => ['code' => 'validation_failed', 'message' => 'The request payload is invalid.']],
            ],
            'resources' => [
                'workspaces' => [
                    'GET /api/workspaces',
                    'POST /api/workspaces',
                    'GET /api/workspaces/{id}',
                    'GET /api/workspaces/{id}/members',
                    'GET /api/workspaces/{id}/projects',
                    'POST /api/workspaces/{id}/projects',
                    'GET /api/workspaces/{id}/invitations',
                    'POST /api/workspaces/{id}/invitations',
                    'GET /api/workspaces/{id}/environments',
                    'POST /api/workspaces/{id}/environments',
                ],
                'projects' => [
                    'GET /api/projects/{id}',
                    'GET /api/projects/{id}/members',
                    'POST /api/projects/{id}/members',
                    'GET /api/projects/{id}/collections',
                    'POST /api/projects/{id}/collections',
                    'GET /api/projects/{id}/auth-profiles',
                    'POST /api/projects/{id}/auth-profiles',
                ],
                'authProfiles' => [
                    'GET /api/auth-profiles/{id}',
                    'PATCH /api/auth-profiles/{id}',
                    'DELETE /api/auth-profiles/{id}',
                ],
                'collections' => [
                    'GET /api/collections/{id}',
                    'PATCH /api/collections/{id}',
                    'DELETE /api/collections/{id}',
                    'GET /api/collections/{id}/folders',
                    'POST /api/collections/{id}/folders',
                    'GET /api/collections/{id}/requests',
                    'POST /api/collections/{id}/requests',
                ],
                'folders' => [
                    'GET /api/folders/{id}',
                    'PATCH /api/folders/{id}',
                    'DELETE /api/folders/{id}',
                ],
                'requests' => [
                    'GET /api/requests/{id}',
                    'PATCH /api/requests/{id}',
                    'DELETE /api/requests/{id}',
                    'GET /api/requests/{id}/versions',
                    'GET /api/requests/{requestId}/versions/{versionId}',
                    'POST /api/requests/{id}/execute',
                    'GET /api/requests/{id}/executions',
                    'GET /api/request-executions/{id}',
                ],
                'environments' => [
                    'GET /api/environments/{id}',
                    'PATCH /api/environments/{id}',
                    'DELETE /api/environments/{id}',
                    'GET /api/environments/{id}/variables',
                    'POST /api/environments/{id}/variables',
                    'GET /api/environment-variables/{id}',
                    'PATCH /api/environment-variables/{id}',
                    'DELETE /api/environment-variables/{id}',
                ],
            ],
            'apiRequestPayload' => [
                'preferredFields' => ['headers', 'queryParams', 'body', 'authMode', 'authProfileId', 'authOverride'],
                'compatibilityAliases' => ['queryParameters', 'auth', 'authConfig'],
                'authModes' => ['none', 'project_profile', 'inline'],
                'inlineAuthTypes' => ['basic', 'bearer', 'api_key'],
            ],
            'authProfilePayload' => [
                'fields' => ['name', 'type', 'description', 'config'],
                'types' => ['basic', 'bearer', 'api_key'],
            ],
        ]);
    }
}
