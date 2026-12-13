<?php
declare(strict_types=1);

namespace hiapi\Core\Http;

use hiapi\Core\Utils\CIDR;

final class TrustedNetworks
{
    public function __construct(
        /**
         * @var array<string, mixed> networks keyed by CIDR
         */
        private readonly array $networks
    ) {
    }

    public function contains(string $ip): bool
    {
        return CIDR::matchBulk($ip, $this->networks);
    }
}
