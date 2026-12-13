<?php
declare(strict_types=1);

namespace hiapi\Core\Http\Psr15\Middleware;

use hiapi\Core\Http\PassedUserIp;
use hiapi\Core\Http\RealIpResolver;
use hiapi\Core\Http\UserIpPolicy;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class UserRealIpMiddleware implements MiddlewareInterface
{
    public const ATTRIBUTE_NAME = 'user-real-ip';

    private const FORWARDED_FOR_HEADER = 'X-Forwarded-For';

    public function __construct(
        private readonly RealIpResolver $realIpResolver,
        private readonly UserIpPolicy $userIpPolicy,
        private readonly PassedUserIp $passedUserIp,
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
        $userIp = $this->userIpPolicy->chooseUserIp($realIp, $this->passedUserIp->find($request));

        if ($userIp !== $realIp) {
            $this->passedUserIp->forget();
        }

        return $request->withAttribute(self::ATTRIBUTE_NAME, $userIp);
    }

    private function resolveRealIp(ServerRequestInterface $request): string
    {
        return $this->realIpResolver->resolve(
            $request->getServerParams()['REMOTE_ADDR'] ?? '',
            $request->getHeaderLine(self::FORWARDED_FOR_HEADER),
        );
    }
}
