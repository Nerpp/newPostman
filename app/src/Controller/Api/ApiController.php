<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\ConstraintViolationListInterface;

abstract class ApiController extends AbstractController
{
    /** @param array<string, mixed> $meta */
    protected function successResponse(mixed $data, int $status = Response::HTTP_OK, array $meta = []): JsonResponse
    {
        $payload = ['data' => $data];
        if ([] !== $meta) {
            $payload['meta'] = $meta;
        }

        return $this->json($payload, $status);
    }

    /** @return array<string, mixed> */
    protected function decodeRequest(Request $request): array
    {
        if ('' === trim($request->getContent())) {
            return [];
        }

        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('Invalid JSON payload.', previous: $exception);
        }

        if (!\is_array($data)) {
            throw new \InvalidArgumentException('JSON payload must decode to an object.');
        }

        return $data;
    }

    protected function validationErrorResponse(ConstraintViolationListInterface $violations): JsonResponse
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
            ];
        }

        return $this->errorResponse(
            'validation_failed',
            'The request payload is invalid.',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            $errors,
        );
    }

    protected function badRequest(string $message): JsonResponse
    {
        return $this->errorResponse('bad_request', $message, Response::HTTP_BAD_REQUEST);
    }

    protected function notFound(string $message): JsonResponse
    {
        return $this->errorResponse('not_found', $message, Response::HTTP_NOT_FOUND);
    }

    protected function noContentResponse(): JsonResponse
    {
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @param list<array<string, mixed>> $details
     */
    protected function errorResponse(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        $payload = [
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];

        if ([] !== $details) {
            $payload['error']['details'] = $details;
        }

        return $this->json($payload, $status);
    }
}
