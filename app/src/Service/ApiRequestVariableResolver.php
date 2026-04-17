<?php

namespace App\Service;

use App\Entity\Environment;
use App\Repository\EnvironmentVariableRepository;

class ApiRequestVariableResolver
{
    public function __construct(
        private readonly EnvironmentVariableRepository $environmentVariableRepository,
        private readonly EnvironmentVariableSecretManager $environmentVariableSecretManager,
    ) {
    }

    /**
     * @param array<string, mixed>|array<int, mixed>|null $value
     * @return array<string, mixed>|array<int, mixed>|string|null
     */
    public function resolveMixed(array|string|null $value, ?Environment $environment): array|string|null
    {
        if (null === $environment) {
            return $value;
        }

        $variables = [];
        foreach ($this->environmentVariableRepository->findByEnvironment($environment) as $variable) {
            if (!$variable->isEnabled()) {
                continue;
            }
            $variables[$variable->getKeyName()] = $this->environmentVariableSecretManager->reveal($variable) ?? '';
        }

        return $this->resolveRecursive($value, $variables);
    }

    /**
     * @param array<string, string> $variables
     * @return array<string, mixed>|array<int, mixed>|string|null
     */
    private function resolveRecursive(array|string|null $value, array $variables): array|string|null
    {
        if (\is_string($value)) {
            return preg_replace_callback('/{{\s*([A-Z0-9_]+)\s*}}/', static fn (array $matches): string => $variables[$matches[1]] ?? $matches[0], $value);
        }

        if (!\is_array($value)) {
            return $value;
        }

        $resolved = [];
        foreach ($value as $key => $item) {
            $resolved[$key] = \is_array($item) || \is_string($item)
                ? $this->resolveRecursive($item, $variables)
                : $item;
        }

        return $resolved;
    }
}
