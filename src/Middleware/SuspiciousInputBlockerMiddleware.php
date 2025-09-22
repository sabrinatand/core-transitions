<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * SuspiciousInputBlockerMiddleware
 *
 * Softly blocks obvious HTML/JS/XSLT payloads across requests.
 * - Non-AJAX form posts: show a friendly flash and redirect back (303).
 * - AJAX posts: return JSON (422) so modals/UIs can show a tidy inline error.
 *
 * IMPORTANT: Register AFTER BodyParserMiddleware so parsed body is available.
 */
class SuspiciousInputBlockerMiddleware implements MiddlewareInterface
{
    /** @var array<string> */
    private array $blockedPatterns = [
        // Script-like content
        '/<\s*script\b/i',
        '/<\/\s*script\s*>/i',
        '/\bon\w+\s*=/i',     // onload=, onclick=, etc.
        '/javascript\s*:/i',
        '/eval\s*\(/i',

        // XSLT/XPath-style constructs
        '/<\s*xsl:/i',
        '/system-property\s*\(/i',
        '/document\s*\(/i',
        '/unparsed-entity-uri\s*\(/i',
    ];

    /** Friendlier, non-technical message shown to users */
    private function userMessage(): string
    {
        return __('We couldn’t save that yet. Please remove unusual symbols (like < or >) or code-like text and try again.');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Merge query + parsed body (ensure arrays/objects are scanned too)
        $input = array_merge(
            $request->getQueryParams(),
            (array)$request->getParsedBody()
        );

        $strings = [];
        $this->collectScalars($input, $strings);

        if (empty($strings)) {
            return $handler->handle($request);
        }

        if (!$this->containsBlockedPattern($strings)) {
            return $handler->handle($request);
        }

        $isAjax = strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';
        $message = $this->userMessage();

        if ($isAjax) {
            // Clean inline error for modals/fetch() flows
            $payload = [
                'success' => false,
                'errors'  => ['_global' => [$message]],
            ];
            return (new Response())
                ->withType('json')
                ->withStatus(422)
                ->withStringBody(json_encode($payload));
        }

        // Non-AJAX: friendly flash + redirect back (PRG: POST -> GET)
        $request->getSession()?->write('Flash.flash', [[
            'message' => $message,
            'key'     => 'flash',
            'element' => 'Flash/error', // or 'Flash/default' for a softer style
            'params'  => [],
        ]]);

        $referer = $request->getHeaderLine('Referer') ?: '/';

        return (new Response())
            ->withHeader('Location', $referer)
            ->withStatus(303);
    }

    /**
     * Recursively collect scalar strings from mixed input.
     *
     * @param mixed $value
     * @param array<int,string> $out
     * @return void
     */
    private function collectScalars(mixed $value, array &$out): void
    {
        if (is_array($value)) {
            foreach ($value as $v) {
                $this->collectScalars($v, $out);
            }
            return;
        }
        if (is_object($value)) {
            foreach (get_object_vars($value) as $v) {
                $this->collectScalars($v, $out);
            }
            return;
        }
        if (is_scalar($value)) {
            $out[] = (string)$value;
        }
    }

    /**
     * True if any string matches a blocked pattern.
     *
     * @param array<int,string> $strings
     */
    private function containsBlockedPattern(array $strings): bool
    {
        foreach ($strings as $str) {
            foreach ($this->blockedPatterns as $pattern) {
                if (preg_match($pattern, $str)) {
                    return true;
                }
            }
        }
        return false;
    }
}
