<?php
declare(strict_types=1);

namespace hiapi\tests\unit\Http\Psr15\Middleware;

use hiapi\Core\Http\Psr15\Middleware\UserRealIpMiddleware;
use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\TrustedNetworks;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class UserRealIpMiddlewareTest extends TestCase
{
    private const TRUSTED_PROXY = '10.0.0.5';
    private const TRUSTED_BACKEND = '10.0.0.6';
    private const UNTRUSTED_CLIENT = '203.0.113.7';
    private const FORGED_TRUSTED_IP = '10.0.0.9';
    private const END_USER = '192.0.2.50';

    public static function userIpProvider(): iterable
    {
        yield 'untrusted client cannot pass a user IP' => [
            self::UNTRUSTED_CLIENT,
            ['X-User-Ip' => self::END_USER],
            self::UNTRUSTED_CLIENT,
        ];
        yield 'user IP behind a forged trusted IP is ignored' => [
            self::TRUSTED_PROXY,
            ['X-Forwarded-For' => self::FORGED_TRUSTED_IP . ', ' . self::UNTRUSTED_CLIENT, 'X-User-Ip' => self::END_USER],
            self::UNTRUSTED_CLIENT,
        ];
        yield 'trusted backend passes the user IP' => [
            self::TRUSTED_PROXY,
            ['X-Forwarded-For' => self::TRUSTED_BACKEND, 'X-User-Ip' => self::END_USER],
            self::END_USER,
        ];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('userIpProvider')]
    public function testUserIp(string $remoteAddr, array $headers, string $expectedIp): void
    {
        $request = new ServerRequest(['REMOTE_ADDR' => $remoteAddr], [], '/', 'GET', 'php://memory', $headers);
        $handler = new class implements RequestHandlerInterface {
            public ?ServerRequestInterface $request = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new Response();
            }
        };

        $trustedNetworks = new TrustedNetworks(['10.0.0.0/8' => 1]);
        (new UserRealIpMiddleware(new RealIpResolver($trustedNetworks), $trustedNetworks))->process($request, $handler);

        $this->assertSame($expectedIp, $handler->request->getAttribute(UserRealIpMiddleware::ATTRIBUTE_NAME));
    }
}
