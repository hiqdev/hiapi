<?php
declare(strict_types=1);

namespace hiapi\Core\Http;

final class UserIpPolicy
{
    public function __construct(private readonly TrustedNetworks $trustedNetworks)
    {
    }

    public function chooseUserIp(string $realIp, string $passedUserIp): string
    {
        if ($this->canPassUserIp($realIp) && $passedUserIp !== '') {
            return $passedUserIp;
        }

        return $realIp;
    }

    private function canPassUserIp(string $realIp): bool
    {
        return $this->trustedNetworks->contains($realIp);
    }
}
