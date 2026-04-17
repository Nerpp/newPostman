<?php

namespace App\Service;

use App\Entity\EnvironmentVariable;

class EnvironmentVariableSecretManager
{
    public function __construct(
        private readonly SecretCryptographer $cryptographer,
    ) {
    }

    public function store(EnvironmentVariable $variable, ?string $value, bool $isSecret): void
    {
        if ($isSecret && null !== $value && '' !== $value) {
            $variable
                ->setValue(null)
                ->setEncryptedValue($this->cryptographer->encryptString($value));

            return;
        }

        $variable
            ->setValue($value)
            ->setEncryptedValue(null);
    }

    public function reveal(EnvironmentVariable $variable): ?string
    {
        if (!$variable->isSecret()) {
            return $variable->getValue();
        }

        return $this->cryptographer->decryptString($variable->getEncryptedValue());
    }
}
