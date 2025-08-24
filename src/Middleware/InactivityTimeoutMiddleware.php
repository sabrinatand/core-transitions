<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Response;
use Cake\Routing\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class InactivityTimeoutMiddleware implements MiddlewareInterface
{
    public function __construct(
        private int $maxIdleSeconds = 1800   // 30 minutes
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Cake request has getSession()
        $session  = method_exists($request, 'getSession') ? $request->getSession() : $request->getAttribute('session');
        $identity = $request->getAttribute('identity');
        $now      = time();

        if ($identity) {
            $last = (int)($session?->read('Auth.lastActivity') ?? 0);

            if ($last && ($now - $last) > $this->maxIdleSeconds) {
                // expire session
                $session?->destroy();

                // show a one-shot flash after redirect
                $session?->write('Flash.flash', [[
                    'message' => __('You were logged out due to inactivity.'),
                    'key'     => 'flash',
                    'element' => 'Flash/error',
                    'params'  => [],
                ]]);

                return (new Response())
                    ->withHeader('Location', Router::url('/'))
                    ->withStatus(302);
            }

            $session?->write('Auth.lastActivity', $now);
        }

        return $handler->handle($request);
    }
}
