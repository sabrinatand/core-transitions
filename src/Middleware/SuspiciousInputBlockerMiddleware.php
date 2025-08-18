<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Blocks malicious input payloads like XSLT injection attempts across all requests
 */
class SuspiciousInputBlockerMiddleware implements MiddlewareInterface
{
    private array $blockedPatterns = [
        '/<xsl:/i',
        '/system-property\s*\(/i',
        '/document\s*\(/i',
        '/unparsed-entity-uri\s*\(/i',
        '/<script.*?>/i',
        '/eval\s*\(/i'
    ];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $inputSources = array_merge(
            $request->getQueryParams(),
            (array)$request->getParsedBody()
        );

        foreach ($inputSources as $key => $value) {
            if (!is_scalar($value)) {
                continue;
            }

            foreach ($this->blockedPatterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    throw new ForbiddenException("Malicious input detected.");
                }
            }
        }

        return $handler->handle($request);
    }
}
