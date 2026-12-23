<?php
declare(strict_types=1);

namespace hiapi\tests\unit\Http\Psr15\Middleware;

use hiapi\Core\Http\Psr15\Middleware\UserRealIpMiddleware;
use hiapi\Core\Http\PassedUserIp;
use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\TrustedNetworks;
use hiapi\Core\Http\UserIpPolicy;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class UserRealIpMiddlewareTest extends TestCase
{
    private const OUR_NETWORK = '10.0.0.0/8';
    private const OUR_PROXY = '10.0.0.5';
    private const OUR_BACKEND = '10.0.0.6';
    private const CLIENT = '203.0.113.7';
    private const FORGED_OURS = '10.0.0.9';
    private const END_USER = '192.0.2.50';
    private const OTHER_USER = '192.0.2.60';

    public function testOurBackendPassesTheEndUserIp(): void
    {
        $request = $this->createRequest(self::OUR_PROXY, [
            'X-Forwarded-For' => self::OUR_BACKEND,
            'X-User-Ip' => self::END_USER,
        ]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::END_USER, $realIp);
    }

    public function testOutsiderCannotPassAnEndUserIp(): void
    {
        $request = $this->createRequest(self::CLIENT, [
            'X-User-Ip' => self::END_USER,
        ]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::CLIENT, $realIp);
    }

    public function testEndUserIpBehindAForgedAddressOfOurNetworkIsIgnored(): void
    {
        $request = $this->createRequest(self::OUR_PROXY, [
            'X-Forwarded-For' => self::FORGED_OURS . ', ' . self::CLIENT,
            'X-User-Ip' => self::END_USER,
        ]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::CLIENT, $realIp);
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function parameterPlaces(): iterable
    {
        yield 'in the body' => [['auth_ip' => self::END_USER], []];
        yield 'in the query' => [[], ['auth_ip' => self::END_USER]];
    }

    /**
     * @param array<string, string> $body
     * @param array<string, string> $query
     */
    #[DataProvider('parameterPlaces')]
    public function testOurBackendPassesTheEndUserIpAsParameter(array $body, array $query): void
    {
        $request = $this->createRequest(self::OUR_PROXY, ['X-Forwarded-For' => self::OUR_BACKEND])
            ->withParsedBody($body)
            ->withQueryParams($query);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::END_USER, $realIp);
    }

    public function testHeaderWinsOverParameter(): void
    {
        $request = $this->createRequest(self::OUR_PROXY, [
            'X-Forwarded-For' => self::OUR_BACKEND,
            'X-User-Ip' => self::END_USER,
        ])->withParsedBody(['auth_ip' => self::OTHER_USER]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::END_USER, $realIp);
    }

    public function testInvalidEndUserIpIsIgnored(): void
    {
        $request = $this->createRequest(self::OUR_PROXY, [
            'X-Forwarded-For' => self::OUR_BACKEND,
            'X-User-Ip' => 'not an IP',
        ]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::OUR_BACKEND, $realIp);
    }

    public function testMalformedParameterIsIgnored(): void
    {
        $request = $this->createRequest(self::CLIENT, [])
            ->withParsedBody(['auth_ip' => [self::END_USER]]);

        $realIp = $this->realIpSeenByTheNextHandler($request);

        $this->assertSame(self::CLIENT, $realIp);
    }

    /**
     * @param array<string, string> $headers
     */
    private function createRequest(string $remoteAddr, array $headers): ServerRequestInterface
    {
        return new ServerRequest(['REMOTE_ADDR' => $remoteAddr], [], '/', 'GET', 'php://memory', $headers);
    }

    private function realIpSeenByTheNextHandler(ServerRequestInterface $request): mixed
    {
        $trustedNetworks = new TrustedNetworks([self::OUR_NETWORK => 1]);
        $middleware = new UserRealIpMiddleware(new RealIpResolver($trustedNetworks), new UserIpPolicy($trustedNetworks), new PassedUserIp());
        $nextHandler = new class implements RequestHandlerInterface {
            public ?ServerRequestInterface $request = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new Response();
            }
        };

        $middleware->process($request, $nextHandler);

        return $nextHandler->request?->getAttribute(UserRealIpMiddleware::ATTRIBUTE_NAME);
    }
}
