<?php

namespace App\Service;

class DnsResolver
{
    /** @var null|callable(string): list<string> */
    private static mixed $resolverOverride = null;

    public static function setResolverOverrideForTests(mixed $resolver): void
    {
        self::$resolverOverride = $resolver;
    }

    /** @return list<string> */
    public function resolve(string $host): array
    {
        if (\is_callable(self::$resolverOverride)) {
            $resolved = (self::$resolverOverride)($host);

            return \is_array($resolved) ? array_values(array_unique(array_map('strval', $resolved))) : [];
        }

        if (false !== filter_var($host, \FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ips = [];
        foreach (dns_get_record($host, \DNS_A + \DNS_AAAA) ?: [] as $record) {
            if (isset($record['ip']) && \is_string($record['ip'])) {
                $ips[] = $record['ip'];
            }
            if (isset($record['ipv6']) && \is_string($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }
}
