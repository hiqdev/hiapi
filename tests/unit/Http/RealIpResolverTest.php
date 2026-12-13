<?php
declare(strict_types=1);

namespace hiapi\tests\unit\Http;

use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\TrustedNetworks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RealIpResolverTest extends TestCase
{
    private const TRUSTED_PROXY = '10.0.0.5';
    private const TRUSTED_BACKEND = '10.0.0.6';
    private const UNTRUSTED_CLIENT = '203.0.113.7';
    private const FORWARDED_CLIENT = '198.51.100.20';
    private const FORGED_IP = '192.0.2.66';
    private const FORGED_TRUSTED_IP = '10.0.0.9';

    public static function clientIpProvider(): iterable
    {
        yield 'untrusted remote ignores the header' => [self::UNTRUSTED_CLIENT, self::FORWARDED_CLIENT, self::UNTRUSTED_CLIENT];
        yield 'trusted proxy without the header' => [self::TRUSTED_PROXY, '', self::TRUSTED_PROXY];
        yield 'trusted proxy forwards a valid IP' => [self::TRUSTED_PROXY, self::FORWARDED_CLIENT . ', ' . self::TRUSTED_BACKEND, self::FORWARDED_CLIENT];
        yield 'trusted proxy forwards a non-IP value' => [self::TRUSTED_PROXY, 'unknown', self::TRUSTED_PROXY];
        yield 'trusted proxy forwards an IP with a port' => [self::TRUSTED_PROXY, self::FORWARDED_CLIENT . ':443', self::TRUSTED_PROXY];
        yield 'forged IP in front of the real client' => [self::TRUSTED_PROXY, self::FORGED_IP . ', ' . self::UNTRUSTED_CLIENT, self::UNTRUSTED_CLIENT];
        yield 'forged trusted IP in front of the real client' => [self::TRUSTED_PROXY, self::FORGED_TRUSTED_IP . ', ' . self::UNTRUSTED_CLIENT, self::UNTRUSTED_CLIENT];
    }

    #[DataProvider('clientIpProvider')]
    public function testResolve(string $remoteAddr, string $forwardedFor, string $expectedIp): void
    {
        $resolver = new RealIpResolver(new TrustedNetworks(['10.0.0.0/8' => 1]));

        $this->assertSame($expectedIp, $resolver->resolve($remoteAddr, $forwardedFor));
    }
}
