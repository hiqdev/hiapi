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
        return $handler->handle($this->prepare($request));
    }

    private function prepare(ServerRequestInterface $request): ServerRequestInterface
    {
        $clientIp = $this->getClientIp($request);
        $request = $request->withAttribute(self::ATTRIBUTE_NAME, $clientIp);

        if (!$this->trustedNetworks->contains($clientIp)) {
            return $request;
        }

        $userIp = $this->getUserIp($request);
        if ($userIp === '' || $userIp === $clientIp) {
            return $request;
        }

        return $this->setNewIp($request, $userIp);
    }

    private function getClientIp(ServerRequestInterface $request): string
    {
        return $this->realIpResolver->resolve(
            $request->getServerParams()['REMOTE_ADDR'] ?? '',
            $request->getHeaderLine('X-Forwarded-For'),
        );
    }

    private function getUserIp(ServerRequestInterface $request): string
    {
        $change = $request->getHeaderLine('X-User-Ip') ?: $this->getParam($request, 'auth_ip');

        return filter_var($change, FILTER_VALIDATE_IP) ?: '';
    }

    private function setNewIp(ServerRequestInterface $request, string $ip)
    {
        unset($_REQUEST['auth_ip']);

        return $request->withAttribute(self::ATTRIBUTE_NAME, $ip);
    }

    private function getParam(ServerRequestInterface $request, string $name): ?string
    {
        return $request->getParsedBody()[$name] ?? $request->getQueryParams()[$name] ?? null;
    }
}
