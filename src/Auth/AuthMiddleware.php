<?php

namespace hiapi\Core\Auth;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

abstract class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->authenticate($request);

        return $handler->handle($request);
    }

    abstract public function authenticate(ServerRequestInterface $request);

    protected function getAccessToken(ServerRequestInterface $request): ?string
    {
        return $this->getBearerToken($request) ?? $this->getParam($request, 'access_token');
    }

    protected function getBearerToken(ServerRequestInterface $request): ?string
    {
        $header = $request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+([a-zA-Z0-9._-]{30,})$/', $header, $matches)) {
            return $matches[1] ?? null;
        }

        return null;
    }

    public function getParam(ServerRequestInterface $request, string $name): ?string
    {
        return $this->toStringOrNull($this->findRawParam($request, $name));
    }

    private function findRawParam(ServerRequestInterface $request, string $name): mixed
    {
        return $request->getParsedBody()[$name] ?? $request->getQueryParams()[$name] ?? null;
    }

    private function toStringOrNull(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}
