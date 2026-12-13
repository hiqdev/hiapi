<?php
declare(strict_types=1);

namespace hiapi\Core\Http;

use Psr\Http\Message\ServerRequestInterface;

final class PassedUserIp
{
    private const HEADER = 'X-User-Ip';
    private const PARAM = 'auth_ip';

    public function find(ServerRequestInterface $request): string
    {
        $userIp = $request->getHeaderLine(self::HEADER) ?: $this->findParam($request);

        return filter_var($userIp, FILTER_VALIDATE_IP) ?: '';
    }

    public function forget(): void
    {
        unset($_REQUEST[self::PARAM]);
    }

    private function findParam(ServerRequestInterface $request): ?string
    {
        $value = $request->getParsedBody()[self::PARAM] ?? $request->getQueryParams()[self::PARAM] ?? null;

        return is_string($value) ? $value : null;
    }
}
