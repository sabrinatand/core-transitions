<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Blocks malicious input payloads like XSLT/JS injection across all requests.
 * Returns JSON (422) for AJAX requests so modals can show a clean error.
 */
class SuspiciousInputBlockerMiddleware implements MiddlewareInterface
{
    /** @var array<string> */
    private array $blockedPatterns = [
        // JS/script
        '/<script\b/i',
        '/<\/script>/i',
        '/eval\s*\(/i',

        // XSLT/XPath-y bits
        '/<xsl:/i',
        '/system-property\s*\(/i',
        '/document\s*\(/i',
        '/unparsed-entity-uri\s*\(/i',
    ];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // IMPORTANT: Put this middleware AFTER BodyParserMiddleware so parsed body is available.
        $inputSources = array_merge(
            $request->getQueryParams(),
            (array)$request->getParsedBody()
        );

        $isAjax = strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';

        // Shallow scan (sufficient for form posts)
        foreach ($inputSources as $value) {
            if (!is_scalar($value)) {
                // If you want to be extra strict, you can recursively scan arrays here.
                continue;
            }
            $str = (string)$value;
            foreach ($this->blockedPatterns as $pattern) {
                if (preg_match($pattern, $str)) {
                    if ($isAjax) {
                        // Return JSON 422 so the popup can surface a tidy error
                        $payload = [
                            'success' => false,
                            'errors'  => [
                                '_global' => [__('HTML or scripts are not allowed.')],
                            ],
                        ];
                        return (new Response())
                            ->withType('json')
                            ->withStatus(422)
                            ->withStringBody(json_encode($payload));
                    }
                    // Non-AJAX: render the standard 403 error page
                    throw new ForbiddenException('Malicious input detected.');
                }
            }
        }

        return $handler->handle($request);
    }
}
