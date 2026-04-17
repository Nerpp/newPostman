<?php

namespace App\Service;

use App\Entity\ProjectAuthProfile;

class AuthConfigurationManager
{
    public function __construct(
        private readonly SecretCryptographer $cryptographer,
    ) {
    }

    public function normalizeMode(mixed $value, string $field = 'authMode'): string
    {
        $mode = strtolower(trim((string) $value));

        if (!\in_array($mode, ['none', 'project_profile', 'inline'], true)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be one of: none, project_profile, inline.', $field));
        }

        return $mode;
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    public function normalizeInlineConfig(mixed $value, string $field = 'authOverride'): ?array
    {
        if (null === $value) {
            return null;
        }

        if (!\is_array($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be an object or null.', $field));
        }

        $type = $this->normalizeType($value['type'] ?? null, sprintf('%s.type', $field), true);
        if (null === $type) {
            return null;
        }

        return $this->normalizeConfigByType($type, $value, $field);
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    public function normalizeReusableConfig(mixed $value, string $field = 'config'): array
    {
        if (!\is_array($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be an object.', $field));
        }

        $type = $this->normalizeType($value['type'] ?? null, sprintf('%s.type', $field), false);
        \assert(null !== $type);

        return $this->normalizeConfigByType($type, $value, $field);
    }

    /**
     * @param array<string, mixed>|null $normalized
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>|null
     */
    public function completeConfig(?array $normalized, ?array $existing, string $field): ?array
    {
        if (null === $normalized) {
            return null;
        }

        $type = $this->normalizeType($normalized['type'] ?? null, sprintf('%s.type', $field), false);
        \assert(null !== $type);

        $existingType = null;
        if (\is_array($existing)) {
            $existingType = $this->normalizeType($existing['type'] ?? null, sprintf('%s.type', $field), true);
        }
        if ($existingType !== $type) {
            $existing = null;
        }

        $completed = match ($type) {
            ProjectAuthProfile::TYPE_BEARER => [
                'type' => $type,
                'token' => $this->preferExistingSecret($normalized['token'] ?? null, $existing['token'] ?? null),
            ],
            ProjectAuthProfile::TYPE_BASIC => [
                'type' => $type,
                'username' => $this->preferExistingValue($normalized['username'] ?? null, $existing['username'] ?? null),
                'password' => $this->preferExistingSecret($normalized['password'] ?? null, $existing['password'] ?? null),
            ],
            ProjectAuthProfile::TYPE_API_KEY => [
                'type' => $type,
                'placement' => $this->preferExistingValue($normalized['placement'] ?? null, $existing['placement'] ?? 'header') ?: 'header',
                'name' => $this->preferExistingValue($normalized['name'] ?? null, $existing['name'] ?? null),
                'value' => $this->preferExistingSecret($normalized['value'] ?? null, $existing['value'] ?? null),
            ],
        };

        $this->assertComplete($completed, $field);

        return $completed;
    }

    /**
     * @param array<string, mixed>|null $config
     * @return array{encrypted: string|null, preview: array<string, mixed>|null}
     */
    public function prepareForStorage(?array $config): array
    {
        return [
            'encrypted' => null !== $config ? $this->cryptographer->encryptArray($config) : null,
            'preview' => $this->buildPreview($config),
        ];
    }

    /**
     * @param array<string, mixed>|null $config
     * @return array<string, mixed>|null
     */
    public function buildPreview(?array $config): ?array
    {
        if (null === $config) {
            return null;
        }

        $type = $this->normalizeType($config['type'] ?? null, 'config.type', false);
        \assert(null !== $type);

        return match ($type) {
            ProjectAuthProfile::TYPE_BEARER => [
                'type' => $type,
                'token' => null,
                'tokenMasked' => $this->hasValue($config['token'] ?? null),
            ],
            ProjectAuthProfile::TYPE_BASIC => [
                'type' => $type,
                'username' => $this->nullableTrimmedString($config['username'] ?? null),
                'password' => null,
                'passwordMasked' => $this->hasValue($config['password'] ?? null),
            ],
            ProjectAuthProfile::TYPE_API_KEY => [
                'type' => $type,
                'placement' => $this->nullableTrimmedString($config['placement'] ?? 'header') ?? 'header',
                'name' => $this->nullableTrimmedString($config['name'] ?? null),
                'value' => null,
                'valueMasked' => $this->hasValue($config['value'] ?? null),
            ],
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decrypt(?string $encrypted): ?array
    {
        $decrypted = $this->cryptographer->decryptArray($encrypted);
        if ([] === $decrypted) {
            return null;
        }

        return $this->completeConfig(
            $this->normalizeInlineConfig($decrypted, 'config'),
            null,
            'config'
        );
    }

    private function normalizeType(mixed $value, string $field, bool $allowNone): ?string
    {
        $type = strtolower(trim((string) $value));
        if ('' === $type || ('none' === $type && $allowNone)) {
            return null;
        }

        if ('apikey' === $type) {
            return ProjectAuthProfile::TYPE_API_KEY;
        }

        if (!\in_array($type, ProjectAuthProfile::allowedTypes(), true)) {
            $allowed = implode(', ', $allowNone ? ['none', ...ProjectAuthProfile::allowedTypes()] : ProjectAuthProfile::allowedTypes());
            throw new \InvalidArgumentException(sprintf('Field "%s" must be one of: %s.', $field, $allowed));
        }

        return $type;
    }

    /**
     * @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    private function normalizeConfigByType(string $type, array $value, string $field): array
    {
        return match ($type) {
            ProjectAuthProfile::TYPE_BEARER => [
                'type' => $type,
                'token' => $this->normalizeScalarToString($value['token'] ?? null, sprintf('%s.token', $field)),
            ],
            ProjectAuthProfile::TYPE_BASIC => [
                'type' => $type,
                'username' => $this->normalizeScalarToString($value['username'] ?? null, sprintf('%s.username', $field)),
                'password' => $this->normalizeScalarToString($value['password'] ?? null, sprintf('%s.password', $field)),
            ],
            ProjectAuthProfile::TYPE_API_KEY => [
                'type' => $type,
                'placement' => $this->normalizePlacement($value, $field),
                'name' => $this->normalizeApiKeyName($value, $field),
                'value' => $this->normalizeScalarToString($value['value'] ?? null, sprintf('%s.value', $field)),
            ],
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private function assertComplete(array $config, string $field): void
    {
        $type = (string) $config['type'];

        if (ProjectAuthProfile::TYPE_BEARER === $type && !$this->hasValue($config['token'] ?? null)) {
            throw new \InvalidArgumentException(sprintf('Field "%s.token" is required.', $field));
        }

        if (ProjectAuthProfile::TYPE_BASIC === $type) {
            if (!$this->hasValue($config['username'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('Field "%s.username" is required.', $field));
            }
            if (!$this->hasValue($config['password'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('Field "%s.password" is required.', $field));
            }
        }

        if (ProjectAuthProfile::TYPE_API_KEY === $type) {
            if (!$this->hasValue($config['name'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('Field "%s.name" is required.', $field));
            }
            if (!$this->hasValue($config['value'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('Field "%s.value" is required.', $field));
            }
        }
    }

    /**
     * @param array<string, mixed> $value
     */
    private function normalizePlacement(array $value, string $field): string
    {
        $placement = strtolower(trim((string) ($value['placement'] ?? 'header')));
        if (!\in_array($placement, ['header', 'query'], true)) {
            throw new \InvalidArgumentException(sprintf('Field "%s.placement" must be one of: header, query.', $field));
        }

        return $placement;
    }

    /**
     * @param array<string, mixed> $value
     */
    private function normalizeApiKeyName(array $value, string $field): ?string
    {
        if (array_key_exists('name', $value)) {
            return $this->normalizeScalarToString($value['name'], sprintf('%s.name', $field));
        }

        if (array_key_exists('header', $value)) {
            return $this->normalizeScalarToString($value['header'], sprintf('%s.header', $field));
        }

        if (array_key_exists('queryParam', $value)) {
            return $this->normalizeScalarToString($value['queryParam'], sprintf('%s.queryParam', $field));
        }

        return null;
    }

    private function normalizeScalarToString(mixed $value, string $field): ?string
    {
        if (null === $value) {
            return null;
        }

        if (\is_scalar($value)) {
            return trim((string) $value);
        }

        throw new \InvalidArgumentException(sprintf('Field "%s" must be a scalar or null.', $field));
    }

    private function nullableTrimmedString(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if (\is_scalar($value)) {
            return trim((string) $value);
        }

        return null;
    }

    private function hasValue(mixed $value): bool
    {
        return null !== $value && '' !== trim((string) $value);
    }

    private function preferExistingSecret(mixed $candidate, mixed $existing): ?string
    {
        $candidate = $this->nullableTrimmedString($candidate);
        if ($this->hasValue($candidate)) {
            return $candidate;
        }

        return $this->nullableTrimmedString($existing);
    }

    private function preferExistingValue(mixed $candidate, mixed $existing): ?string
    {
        $candidate = $this->nullableTrimmedString($candidate);
        if (null !== $candidate && '' !== $candidate) {
            return $candidate;
        }

        return $this->nullableTrimmedString($existing);
    }
}
