<?php

namespace App\Service;

use App\Entity\ApiRequest;

class WebApiRequestFormMapper
{
    public function __construct(
        private readonly AuthConfigurationManager $authConfigurationManager,
    ) {
    }

    /**
     * @return array{
     *   name: string,
     *   method: string,
     *   url: string,
     *   description: ?string,
     *   headers: array<int, array<string, mixed>>,
     *   queryParams: array<int, array<string, mixed>>,
     *   body: array<string, mixed>|null,
     *   authMode: string,
     *   authProfileId: int|null,
     *   authOverride: array<string, mixed>|null,
     *   authConfig: array<string, mixed>|null
     * }
     */
    public function map(array $payload): array
    {
        $method = strtoupper(trim((string) ($payload['method'] ?? ApiRequest::METHOD_GET)));
        if (!\in_array($method, ApiRequest::allowedMethods(), true)) {
            throw new \InvalidArgumentException('La methode HTTP est invalide.');
        }

        $bodyMode = strtolower(trim((string) ($payload['body_mode'] ?? 'raw')));
        if (!\in_array($bodyMode, ['raw', 'json'], true)) {
            throw new \InvalidArgumentException('Le mode du body doit etre "raw" ou "json".');
        }

        $authMode = strtolower(trim((string) ($payload['auth_mode'] ?? 'none')));
        if (!\in_array($authMode, ['none', 'project_profile', 'inline'], true)) {
            throw new \InvalidArgumentException('Le mode d\'authentification est invalide.');
        }

        $body = $this->mapBody($bodyMode, (string) ($payload['body_content'] ?? ''));
        $authOverride = $this->mapAuthConfig($authMode, $payload);

        return [
            'name' => trim((string) ($payload['name'] ?? '')),
            'method' => $method,
            'url' => trim((string) ($payload['url'] ?? '')),
            'description' => $this->normalizeOptionalString($payload['description'] ?? null),
            'headers' => $this->parseHeaders((string) ($payload['headers_text'] ?? '')),
            'queryParams' => $this->parseQueryParams((string) ($payload['query_params_text'] ?? '')),
            'body' => $body,
            'authMode' => $authMode,
            'authProfileId' => $this->normalizeOptionalPositiveInt($payload['auth_profile_id'] ?? null),
            'authOverride' => $authOverride,
            'authConfig' => $authOverride,
        ];
    }

    public function headersToText(array $headers): string
    {
        $lines = [];
        foreach ($headers as $header) {
            if (!\is_array($header) || !isset($header['key'])) {
                continue;
            }

            $prefix = (isset($header['enabled']) && false === (bool) $header['enabled']) ? '# ' : '';
            $lines[] = sprintf('%s%s: %s', $prefix, (string) $header['key'], (string) ($header['value'] ?? ''));
        }

        return implode("\n", $lines);
    }

    public function queryParamsToText(array $queryParams): string
    {
        $lines = [];
        foreach ($queryParams as $parameter) {
            if (!\is_array($parameter) || !isset($parameter['key'])) {
                continue;
            }

            $prefix = (isset($parameter['enabled']) && false === (bool) $parameter['enabled']) ? '# ' : '';
            $lines[] = sprintf('%s%s=%s', $prefix, (string) $parameter['key'], (string) ($parameter['value'] ?? ''));
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseHeaders(string $input): array
    {
        $headers = [];
        foreach (preg_split('/\R/', $input) ?: [] as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }

            $enabled = true;
            if (str_starts_with($line, '#')) {
                $enabled = false;
                $line = trim(substr($line, 1));
            }

            $separator = strpos($line, ':');
            if (false === $separator) {
                throw new \InvalidArgumentException(sprintf('Entete invalide: "%s". Utilise le format "Header: value".', $line));
            }

            $key = trim(substr($line, 0, $separator));
            $value = trim(substr($line, $separator + 1));
            if ('' === $key) {
                throw new \InvalidArgumentException('Le nom d\'un entete ne peut pas etre vide.');
            }

            $headers[] = [
                'key' => $key,
                'value' => $value,
                'enabled' => $enabled,
            ];
        }

        return $headers;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseQueryParams(string $input): array
    {
        $queryParams = [];
        foreach (preg_split('/\R/', $input) ?: [] as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }

            $enabled = true;
            if (str_starts_with($line, '#')) {
                $enabled = false;
                $line = trim(substr($line, 1));
            }

            $separator = strpos($line, '=');
            if (false === $separator) {
                throw new \InvalidArgumentException(sprintf('Query param invalide: "%s". Utilise le format "key=value".', $line));
            }

            $key = trim(substr($line, 0, $separator));
            $value = trim(substr($line, $separator + 1));
            if ('' === $key) {
                throw new \InvalidArgumentException('Le nom d\'un query param ne peut pas etre vide.');
            }

            $queryParams[] = [
                'key' => $key,
                'value' => $value,
                'enabled' => $enabled,
            ];
        }

        return $queryParams;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapBody(string $bodyMode, string $bodyContent): ?array
    {
        $bodyContent = trim($bodyContent);
        if ('' === $bodyContent) {
            return null;
        }

        if ('json' === $bodyMode) {
            try {
                $decoded = json_decode($bodyContent, true, 512, \JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new \InvalidArgumentException('Le body JSON est invalide.', previous: $exception);
            }

            if (!\is_array($decoded)) {
                throw new \InvalidArgumentException('Le body JSON doit representer un objet ou un tableau JSON.');
            }

            return [
                'mode' => 'json',
                'content' => $decoded,
            ];
        }

        return [
            'mode' => 'raw',
            'content' => $bodyContent,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    private function mapAuthConfig(string $authMode, array $payload): ?array
    {
        if ('inline' !== $authMode) {
            return null;
        }

        $type = strtolower(trim((string) ($payload['auth_inline_type'] ?? 'bearer')));
        if (!\in_array($type, ['bearer', 'basic', 'api_key'], true)) {
            throw new \InvalidArgumentException('Le type d\'authentification inline est invalide.');
        }

        return $this->authConfigurationManager->normalizeInlineConfig(match ($type) {
            'bearer' => [
                'type' => 'bearer',
                'token' => trim((string) ($payload['auth_token'] ?? '')),
            ],
            'basic' => [
                'type' => 'basic',
                'username' => trim((string) ($payload['auth_username'] ?? '')),
                'password' => (string) ($payload['auth_password'] ?? ''),
            ],
            'api_key' => [
                'type' => 'api_key',
                'placement' => strtolower(trim((string) ($payload['auth_api_key_placement'] ?? 'header'))),
                'name' => trim((string) ($payload['auth_api_key_name'] ?? 'X-API-Key')),
                'value' => trim((string) ($payload['auth_api_key_value'] ?? '')),
            ],
        }, 'authOverride');
    }

    private function normalizeOptionalString(mixed $value): ?string
    {
        $string = trim((string) $value);

        return '' !== $string ? $string : null;
    }

    private function normalizeOptionalPositiveInt(mixed $value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_scalar($value) || !is_numeric((string) $value) || (int) $value < 1) {
            throw new \InvalidArgumentException('Le profil d\'authentification selectionne est invalide.');
        }

        return (int) $value;
    }
}
