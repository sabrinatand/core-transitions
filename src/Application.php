<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     3.3.0
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App;

use Authentication\AuthenticationService;
use Authentication\AuthenticationServiceInterface;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\Middleware\AuthorizationMiddleware;
use Authorization\Policy\MapResolver;
use Authorization\Policy\OrmResolver;
use Authentication\Identifier\AbstractIdentifier;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Datasource\FactoryLocator;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\ORM\Locator\TableLocator;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\Routing\Router;
use Psr\Http\Message\ServerRequestInterface;
use Authentication\Middleware\AuthenticationMiddleware;
use Authentication\AuthenticationServiceProviderInterface;
use Authorization\AuthorizationServiceProviderInterface;
use Authorization\Policy\ResolverCollection;
use Cake\Http\ServerRequest;
use Authentication\Identity as AuthnIdentity;
use App\Middleware\InactivityTimeoutMiddleware;
use App\Middleware\AuthorizationRedirectMiddleware;


use App\Middleware\SuspiciousInputBlockerMiddleware;
/**
 * Application setup class.
 *
 * This defines the bootstrapping logic and middleware layers you
 * want to use in your application.
 *
 * @extends \Cake\Http\BaseApplication<\App\Application>
 */
class Application extends BaseApplication implements AuthenticationServiceProviderInterface, AuthorizationServiceProviderInterface
{
    /**
     * Load all the application configuration and bootstrap logic.
     *
     * @return void
     */
    public function bootstrap(): void
    {
        // Call parent to load bootstrap from files.
        parent::bootstrap();
//        Configure::write('DebugKit.ignoreAuthorization', true);
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization'); // security - authorisation
        $this->addPlugin('ContentBlocks');

        if (PHP_SAPI !== 'cli') {
            // The bake plugin requires fallback table classes to work properly
            FactoryLocator::add('Table', (new TableLocator())->allowFallbackClass(false));
        }
        // Load the central ACL matrix (config/acl.php)
        try {
            // Use the default PHP config reader (configured in config/bootstrap.php)
            Configure::load('acl', 'default', true);

            // (optional) sanity log — remove after you see it work
            \Cake\Log\Log::debug('BOOT: RequestAcl='.json_encode(Configure::read('RequestAcl')));

        } catch (\Throwable $e) {
            // no-op: file may not exist in some environments
        }
    }

    /**
     * Setup the middleware queue your application will use.
     *
     * @param \Cake\Http\MiddlewareQueue $middlewareQueue The middleware queue to setup.
     * @return \Cake\Http\MiddlewareQueue The updated middleware queue.
     */
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue

            // Catch any exceptions in the lower layers,
            // and make an error page/response
            ->add(new ErrorHandlerMiddleware(Configure::read('Error'), $this))

            // Handle plugin/theme assets like CakePHP normally does.
            ->add(new AssetMiddleware([
                'cacheTime' => Configure::read('Asset.cacheTime'),
            ]))
            // Add routing middleware.
            // If you have a large number of routes connected, turning on routes
            // caching in production could improve performance.
            // See https://github.com/CakeDC/cakephp-cached-routing
            ->add(new RoutingMiddleware($this))

            // Parse various types of encoded request bodies so that they are
            // available as array through $request->getData()
            // https://book.cakephp.org/5/en/controllers/middleware.html#body-parser-middleware
            ->add(new BodyParserMiddleware())
            // Cross Site Request Forgery (CSRF) Protection Middleware
            // https://book.cakephp.org/5/en/security/csrf.html#cross-site-request-forgery-csrf-middleware
            ->add(new CsrfProtectionMiddleware([
                'httponly' => true,
            ]))
            // Block suspicious input patterns like XSLT injection, eval(), <script>, etc.
            // Applies to all query parameters and request bodies
            ->add(new SuspiciousInputBlockerMiddleware())

            ->add(new AuthenticationMiddleware($this))

//            ->add(new InactivityTimeoutMiddleware(1800))

        // Inject a 'public' identity when no user is logged in.
        // NOTE: this MUST be BEFORE AuthorizationMiddleware.
            ->add(function ($request, $handler) {
                if (!$request->getAttribute('identity')) {
                    $request = $request->withAttribute(
                        'identity',
                        new AuthnIdentity(['role' => 'public'], []) // pass [] as config
                    );
                }
                return $handler->handle($request);
            })
            ->add(new AuthorizationMiddleware($this, [
                'unauthorizedHandler' => ['className' => 'Authorization.Exception'],
                'requireAuthorizationCheck' => true,
            ]))
            ->add(new AuthorizationRedirectMiddleware('/'));



        return $middlewareQueue;
    }

    /**
     * Register application container services.
     *
     * @param \Cake\Core\ContainerInterface $container The Container to update.
     * @return void
     * @link https://book.cakephp.org/5/en/development/dependency-injection.html#dependency-injection
     */
    public function services(ContainerInterface $container): void
    {
    }
    public function getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface
    {
        $service = new AuthenticationService();
        // Define where user should be redirected to when they are not authenticated
        $service->setConfig([
            'unauthenticatedRedirect' => Router::url([
                'prefix' => false,
                'plugin' => null,
                'controller' => 'Accounts',
                'action' => 'login',
            ]),
            'queryParam' => 'redirect',
        ]);

        $fields = [
            AbstractIdentifier::CREDENTIAL_USERNAME => 'email',
            AbstractIdentifier::CREDENTIAL_PASSWORD => 'password',
        ];

        // Load the authenticators. Session should be first.
        $service->loadAuthenticator('Authentication.Session', [
            // 对 AJAX / fetch 请求禁用重定向
            'unauthenticatedRedirect' => null,
        ]);
        $service->loadAuthenticator('Authentication.Form', [
            'fields' => $fields,
            'loginUrl' => Router::url([
                'prefix' => false,
                'plugin' => null,
                'controller' => 'Accounts',
                'action' => 'login',
            ]),
            'unauthenticatedRedirect' => null,
        ]);


        $service->loadIdentifier('Authentication.Password', [
            'fields' => [
                'username' => 'email',
                'password' => 'password',
            ],
            'resolver' => [
                'className' => 'Authentication.Orm',
                'userModel' => 'Accounts',
            ],
        ]);
        return $service;
    }
    // Security - authorisation service
    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        // Map the concrete Cake request class to your RequestPolicy
        $map = new MapResolver();
        $map->map(ServerRequest::class, \App\Policy\RequestPolicy::class);

        // Combine MapResolver (for requests) + OrmResolver (for entities)
        $resolver = new ResolverCollection([
            $map,
            new OrmResolver(),
        ]);

        return new AuthorizationService($resolver);
    }
}
