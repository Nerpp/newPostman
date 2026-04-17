<?php

namespace App\Service;

use App\Entity\Environment;
use App\Entity\ProjectAuthProfile;

class HttpAuthApplier
{
    public function __construct(
        private readonly ApiRequestVariableResolver $variableResolver,
    ) {
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $query
     * @param array<string, mixed>|null $authConfig
     * @return array{headers: array<string, string>, query: array<string, string>}
     */
    public function apply(array $headers, array $query, ?array $authConfig, ?Environment $environment = null): array
    {
        if (null === $authConfig || !isset($authConfig['type'])) {
            return ['headers' => $headers, 'query' => $query];
        }

        $type = strtolower((string) $authConfig['type']);

        if (ProjectAuthProfile::TYPE_BEARER === $type) {
            $headers['Authorization'] = 'Bearer '.(string) $this->variableResolver->resolveMixed((string) ($authConfig['token'] ?? ''), $environment);
        }

        if (ProjectAuthProfile::TYPE_BASIC === $type) {
            $username = (string) $this->variableResolver->resolveMixed((string) ($authConfig['username'] ?? ''), $environment);
            $password = (string) $this->variableResolver->resolveMixed((string) ($authConfig['password'] ?? ''), $environment);
            $headers['Authorization'] = 'Basic '.base64_encode($username.':'.$password);
        }

        if (ProjectAuthProfile::TYPE_API_KEY === $type) {
            $name = trim((string) ($authConfig['name'] ?? ''));
            $value = (string) $this->variableResolver->resolveMixed((string) ($authConfig['value'] ?? ''), $environment);

            if ('query' === strtolower((string) ($authConfig['placement'] ?? 'header'))) {
                $query[$name] = $value;
            } else {
                $headers[$name] = $value;
            }
        }

        return ['headers' => $headers, 'query' => $query];
    }
}
