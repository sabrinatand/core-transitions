<?php
declare(strict_types=1);

namespace App\Middleware;

use Authorization\Exception\AuthorizationRequiredException;
use Authorization\Exception\ForbiddenException;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Cake\Routing\Router;

final class AuthorizationRedirectMiddleware implements MiddlewareInterface
{
    public function __construct(private string $url = '/')
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (ForbiddenException|AuthorizationRequiredException $e) {
            $wantsJson =
                $request->is('ajax') ||
                str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json') ||
                strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';

            if ($wantsJson) {
                $status = ($e instanceof AuthorizationRequiredException) ? 401 : 403;

                $payload = [
                    'success' => false,
                    'message' => ($status === 401)
                        ? __('Unauthenticated')
                        : __('You are not allowed to access that resource.'),
                ];

                return (new Response())
                    ->withType('application/json')
                    ->withStatus($status)
                    ->withStringBody(json_encode($payload, JSON_UNESCAPED_UNICODE));
            }

            $request->getSession()?->write('Flash.flash', [[
                'message' => __('You are not allowed to access that page.'),
                'key'     => 'flash',
                'element' => 'Flash/error',
                'params'  => [],
            ]]);

            return (new Response())
                ->withHeader('Location', Router::url($this->url ?: '/'))
                ->withStatus(302);
        }
    }
}

