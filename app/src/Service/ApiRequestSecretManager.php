<?php

namespace App\Service;

use App\Entity\ApiRequest;

class ApiRequestSecretManager
{
    public function __construct(
        private readonly SecretCryptographer $cryptographer,
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $headers
     * @param array<int, array<string, mixed>> $queryParams
     * @param array<string, mixed>|null $body
     * @param array<string, mixed>|null $authConfig
     * @return array{headers: array<int, array<string, mixed>>, queryParams: array<int, array<string, mixed>>, body: array<string, mixed>|null, authConfig: array<string, mixed>|null, encryptedSecrets: string|null}
     */
    public function prepareForPersistence(array $headers, array $queryParams, ?array $body, ?array $authConfig): array
    {
        $secretPayload = [
            'headers' => $headers,
            'queryParams' => $queryParams,
            'body' => $body,
            'authConfig' => $authConfig,
        ];

        return [
            'headers' => $this->maskSensitiveStructure($headers),
            'queryParams' => $this->maskSensitiveStructure($queryParams),
            'body' => $this->maskSensitiveStructure($body),
            'authConfig' => $this->maskSensitiveStructure($authConfig),
            'encryptedSecrets' => $this->containsSensitiveData($secretPayload) ? $this->cryptographer->encryptArray($secretPayload) : null,
        ];
    }

    /** @return array{headers: array<int, array<string, mixed>>, queryParams: array<int, array<string, mixed>>, body: array<string, mixed>|null, authConfig: array<string, mixed>|null} */
    public function reveal(ApiRequest $apiRequest): array
    {
        $decrypted = $this->cryptographer->decryptArray($apiRequest->getEncryptedSecrets());

        return [
            'headers' => isset($decrypted['headers']) && \is_array($decrypted['headers']) ? $decrypted['headers'] : $apiRequest->getHeaders(),
            'queryParams' => isset($decrypted['queryParams']) && \is_array($decrypted['queryParams']) ? $decrypted['queryParams'] : $apiRequest->getQueryParams(),
            'body' => isset($decrypted['body']) && \is_array($decrypted['body']) ? $decrypted['body'] : $apiRequest->getBody(),
            'authConfig' => isset($decrypted['authConfig']) && \is_array($decrypted['authConfig']) ? $decrypted['authConfig'] : $apiRequest->getAuthConfig(),
        ];
    }

    /** @return array<string|int, mixed>|null */
    public function maskSensitiveStructure(array|null $value): array|null
    {
        if (null === $value) {
            return null;
        }

        $masked = [];
        foreach ($value as $key => $item) {
            if (\is_array($item)) {
                if (isset($item['key']) && \is_string($item['key']) && $this->isSensitiveKey($item['key']) && array_key_exists('value', $item)) {
                    $item['value'] = null;
                    $item['masked'] = true;
                } else {
                    $item = $this->maskSensitiveStructure($item);
                }
            } elseif (\is_string($item) && \is_string($key) && $this->isSensitiveKey($key)) {
                $item = null;
            }

            $masked[$key] = $item;
        }

        return $masked;
    }

    /** @param array<string, mixed>|array<int, mixed>|null $value */
    public function containsSensitiveData(array|null $value): bool
    {
        if (null === $value) {
            return false;
        }

        foreach ($value as $key => $item) {
            if (\is_array($item)) {
                if (isset($item['key']) && \is_string($item['key']) && $this->isSensitiveKey($item['key']) && !empty($item['value'])) {
                    return true;
                }

                if ($this->containsSensitiveData($item)) {
                    return true;
                }
            }

            if (\is_string($key) && $this->isSensitiveKey($key) && null !== $item && '' !== (string) $item) {
                return true;
            }
        }

        return false;
    }

    public function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (['authorization', 'token', 'secret', 'password', 'api-key', 'apikey'] as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }
}
