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
        $realIp = $remoteAddr;

        foreach ($this->hopsFromNearest($forwardedFor) as $hop) {
            if (!$this->canTrustHopReportedBy($hop, $realIp)) {
                break;
            }
            $realIp = $hop;
        }

        return $realIp;
    }

    private function canTrustHopReportedBy(string $hop, string $reporter): bool
    {
        return $this->trustedNetworks->contains($reporter) && $this->isIp($hop);
    }

    private function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * @return list<string>
     */
    private function hopsFromNearest(string $forwardedFor): array
    {
        return array_reverse(array_map('trim', explode(',', $forwardedFor)));
    }
}
