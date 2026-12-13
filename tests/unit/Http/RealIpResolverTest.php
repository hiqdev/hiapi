<?php
declare(strict_types=1);

namespace hiapi\tests\unit\Http;

use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\TrustedNetworks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RealIpResolverTest extends TestCase
{
    private const OUR_NETWORK = '10.0.0.0/8';
    private const OUR_PROXY = '10.0.0.5';
    private const OUR_BACKEND = '10.0.0.6';
    private const CLIENT = '203.0.113.7';
    private const FORGED = '192.0.2.66';
    private const FORGED_OURS = '10.0.0.9';

    public function testDirectCallerIsTheRealIpWhateverItsHeaderSays(): void
    {
        $resolver = $this->createResolver();

        $realIp = $resolver->resolve(self::CLIENT, self::FORGED);

        $this->assertSame(self::CLIENT, $realIp);
    }

    public function testOurProxyIsTheRealIpWhenItForwardsNoHeader(): void
    {
        $resolver = $this->createResolver();

        $realIp = $resolver->resolve(self::OUR_PROXY, '');

        $this->assertSame(self::OUR_PROXY, $realIp);
    }

    public function testClientBehindOurServersIsTheRealIp(): void
    {
        $resolver = $this->createResolver();

        $realIp = $resolver->resolve(self::OUR_PROXY, $this->chain([self::CLIENT, self::OUR_BACKEND]));

        $this->assertSame(self::CLIENT, $realIp);
    }

    public static function forgedChains(): iterable
    {
        yield 'any address' => [[self::FORGED, self::CLIENT]];
        yield 'an address of our own network' => [[self::FORGED_OURS, self::CLIENT]];
    }

    /**
     * @param list<string> $hops
     */
    #[DataProvider('forgedChains')]
    public function testAddressWrittenByTheCallerIsIgnored(array $hops): void
    {
        $resolver = $this->createResolver();

        $realIp = $resolver->resolve(self::OUR_PROXY, $this->chain($hops));

        $this->assertSame(self::CLIENT, $realIp);
    }

    public static function malformedEntries(): iterable
    {
        yield 'not an IP' => ['unknown'];
        yield 'IP with a port' => [self::CLIENT . ':443'];
    }

    #[DataProvider('malformedEntries')]
    public function testMalformedEntryStopsAtTheLastOfOurServers(string $entry): void
    {
        $resolver = $this->createResolver();

        $realIp = $resolver->resolve(self::OUR_PROXY, $entry);

        $this->assertSame(self::OUR_PROXY, $realIp);
    }

    private function createResolver(): RealIpResolver
    {
        return new RealIpResolver(new TrustedNetworks([self::OUR_NETWORK => 1]));
    }

    /**
     * @param list<string> $hops
     */
    private function chain(array $hops): string
    {
        return implode(', ', $hops);
    }
}
