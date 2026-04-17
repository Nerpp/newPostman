<?php

namespace App\Service;

class SsrfGuard
{
    private const BLOCKED_HOSTS = [
        'localhost',
        'metadata.google.internal',
        'metadata',
    ];

    public function __construct(
        private readonly DnsResolver $dnsResolver,
    ) {
    }

    /**
     * @return array{scheme: string, host: string, ips: list<string>}
     */
    public function assertUrlAllowed(string $url): array
    {
        $parts = parse_url($url);
        if (false === $parts || !isset($parts['scheme'], $parts['host'])) {
            throw new \InvalidArgumentException('The request URL is invalid.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (!\in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Only http and https URLs are allowed.');
        }

        $host = strtolower((string) $parts['host']);
        if ($this->isBlockedHost($host)) {
            throw new \InvalidArgumentException('The target host is blocked.');
        }

        $ips = $this->dnsResolver->resolve($host);
        if ([] === $ips) {
            throw new \InvalidArgumentException('Unable to resolve target host.');
        }

        foreach ($ips as $ip) {
            if ($this->isBlockedIp($ip)) {
                throw new \InvalidArgumentException(sprintf('The resolved IP "%s" is blocked.', $ip));
            }
        }

        return [
            'scheme' => $scheme,
            'host' => $host,
            'ips' => $ips,
        ];
    }

    private function isBlockedHost(string $host): bool
    {
        if (\in_array($host, self::BLOCKED_HOSTS, true) || str_ends_with($host, '.localhost')) {
            return true;
        }

        return false;
    }

    private function isBlockedIp(string $ip): bool
    {
        $blockedCidrs = [
            '0.0.0.0/8',
            '10.0.0.0/8',
            '100.64.0.0/10',
            '127.0.0.0/8',
            '169.254.0.0/16',
            '172.16.0.0/12',
            '192.0.0.0/24',
            '192.0.2.0/24',
            '192.168.0.0/16',
            '198.18.0.0/15',
            '198.51.100.0/24',
            '203.0.113.0/24',
            '224.0.0.0/4',
            '240.0.0.0/4',
            '255.255.255.255/32',
            '::/128',
            '::1/128',
            'fc00::/7',
            'fe80::/10',
            'ff00::/8',
            '2001:db8::/32',
        ];

        foreach ($blockedCidrs as $cidr) {
            if ($this->ipInCidr($ip, $cidr)) {
                return true;
            }
        }

        return false;
    }

    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $prefixLength] = explode('/', $cidr, 2);
        $ipBinary = @inet_pton($ip);
        $subnetBinary = @inet_pton($subnet);

        if (false === $ipBinary || false === $subnetBinary || strlen($ipBinary) !== strlen($subnetBinary)) {
            return false;
        }

        $prefix = (int) $prefixLength;
        $bytes = intdiv($prefix, 8);
        $bits = $prefix % 8;

        if ($bytes > 0 && substr($ipBinary, 0, $bytes) !== substr($subnetBinary, 0, $bytes)) {
            return false;
        }

        if (0 === $bits) {
            return true;
        }

        $mask = ~(255 >> $bits) & 255;

        return (ord($ipBinary[$bytes]) & $mask) === (ord($subnetBinary[$bytes]) & $mask);
    }
}
