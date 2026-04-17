<?php

namespace App\Service;

class ApiRequestInputNormalizer
{
    public function __construct(
        private readonly AuthConfigurationManager $authConfigurationManager,
    ) {
    }

    /**
     * @param mixed $value
     * @return array<int, array<string, mixed>>
     */
    public function normalizeKeyValueList(mixed $value, string $field): array
    {
        if (null === $value) {
            return [];
        }

        if (!\is_array($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be an array.', $field));
        }

        $normalized = [];
        foreach (array_values($value) as $index => $item) {
            if (!\is_array($item)) {
                throw new \InvalidArgumentException(sprintf('Field "%s[%d]" must be an object.', $field, $index));
            }

            $key = trim((string) ($item['key'] ?? ''));
            if ('' === $key) {
                throw new \InvalidArgumentException(sprintf('Field "%s[%d].key" must be a non-empty string.', $field, $index));
            }

            $normalized[] = [
                'key' => $key,
                'value' => $this->normalizeScalarToString($item['value'] ?? null, sprintf('%s[%d].value', $field, $index)),
                'enabled' => array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true,
            ];
        }

        return $normalized;
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    public function normalizeBody(mixed $value): ?array
    {
        if (null === $value) {
            return null;
        }

        if (!\is_array($value)) {
            throw new \InvalidArgumentException('Field "body" must be an object or null.');
        }

        $mode = strtolower(trim((string) ($value['mode'] ?? 'raw')));
        if (!\in_array($mode, ['raw', 'json'], true)) {
            throw new \InvalidArgumentException('Field "body.mode" must be one of: raw, json.');
        }

        if (!array_key_exists('content', $value)) {
            return ['mode' => $mode, 'content' => 'json' === $mode ? new \stdClass() : null];
        }

        if ('json' === $mode) {
            if (!\is_array($value['content']) && !$value['content'] instanceof \stdClass) {
                throw new \InvalidArgumentException('Field "body.content" must be an object or array when body.mode is "json".');
            }

            return [
                'mode' => $mode,
                'content' => \is_array($value['content']) ? $value['content'] : [],
            ];
        }

        return [
            'mode' => $mode,
            'content' => $this->normalizeScalarToString($value['content'], 'body.content'),
        ];
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    public function normalizeAuthConfig(mixed $value): ?array
    {
        return $this->authConfigurationManager->normalizeInlineConfig($value, 'authConfig');
    }

    public function normalizeAuthMode(mixed $value): string
    {
        return $this->authConfigurationManager->normalizeMode($value, 'authMode');
    }

    public function normalizeNullablePositiveInt(mixed $value, string $field): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_scalar($value) || !is_numeric((string) $value) || (int) $value < 1) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be a positive integer or null.', $field));
        }

        return (int) $value;
    }

    /**
     * @param mixed $value
     */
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
}
