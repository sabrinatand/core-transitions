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
        } catch (ForbiddenException | AuthorizationRequiredException $e) {
            // one-shot flash message
            $request->getSession()?->write('Flash.flash', [[
                'message' => __('You are not allowed to access that page.'),
                'key'     => 'flash',
                'element' => 'Flash/error',
                'params'  => [],
            ]]);

            return (new Response())
                ->withHeader('Location', Router::url($this->url ?? '/'))
                ->withStatus(302);
        }
    }
}
