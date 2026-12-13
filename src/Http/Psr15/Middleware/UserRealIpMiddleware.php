<?php
declare(strict_types=1);

namespace hiapi\Core\Http\Psr15\Middleware;

use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\TrustedNetworks;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class UserRealIpMiddleware implements MiddlewareInterface
{
    public const ATTRIBUTE_NAME = 'user-real-ip';

    private const FORWARDED_FOR_HEADER = 'X-Forwarded-For';
    private const USER_IP_HEADER = 'X-User-Ip';
    private const USER_IP_PARAM = 'auth_ip';

    public function __construct(
        private readonly RealIpResolver $realIpResolver,
        private readonly TrustedNetworks $trustedNetworks,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($this->withRealIp($request));
    }

    private function withRealIp(ServerRequestInterface $request): ServerRequestInterface
    {
        $realIp = $this->resolveRealIp($request);
        $request = $request->withAttribute(self::ATTRIBUTE_NAME, $realIp);

        if (!$this->trustedNetworks->contains($realIp)) {
            return $request;
        }

        $userIp = $this->findUserIp($request);
        if ($userIp === '' || $userIp === $realIp) {
            return $request;
        }

        $this->forgetUserIpParam();

        return $request->withAttribute(self::ATTRIBUTE_NAME, $userIp);
    }

    private function resolveRealIp(ServerRequestInterface $request): string
    {
        return $this->realIpResolver->resolve(
            $request->getServerParams()['REMOTE_ADDR'] ?? '',
            $request->getHeaderLine(self::FORWARDED_FOR_HEADER),
        );
    }

    private function findUserIp(ServerRequestInterface $request): string
    {
        $userIp = $request->getHeaderLine(self::USER_IP_HEADER) ?: $this->findParam($request, self::USER_IP_PARAM);

        return filter_var($userIp, FILTER_VALIDATE_IP) ?: '';
    }

    private function findParam(ServerRequestInterface $request, string $name): ?string
    {
        return $request->getParsedBody()[$name] ?? $request->getQueryParams()[$name] ?? null;
    }

    private function forgetUserIpParam(): void
    {
        unset($_REQUEST[self::USER_IP_PARAM]);
    }
}
