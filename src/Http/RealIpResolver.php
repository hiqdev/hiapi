<?php
declare(strict_types=1);

namespace hiapi\Core\Http;

final class RealIpResolver
{
    public function __construct(private readonly TrustedNetworks $trustedNetworks)
    {
    }

    public function resolve(string $remoteAddr, string $forwardedFor): string
    {
        $current = $remoteAddr;

        foreach ($this->addressesFromNearest($forwardedFor) as $address) {
            if (!$this->isOurServer($current) || !$this->isIp($address)) {
                break;
            }
            $current = $address;
        }

        return $current;
    }

    private function isOurServer(string $ip): bool
    {
        return $this->trustedNetworks->contains($ip);
    }

    private function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * @return list<string>
     */
    private function addressesFromNearest(string $forwardedFor): array
    {
        return array_reverse(array_map('trim', explode(',', $forwardedFor)));
    }
}
