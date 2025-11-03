<?php
/**
 * Routes configuration.
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * It's loaded within the context of `Application::routes()` method which
 * receives a `RouteBuilder` instance `$routes` as method argument.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/*
 * This file is loaded in the context of the `Application` class.
 * So you can use `$this` to reference the application class instance
 * if required.
 */
return function (RouteBuilder $routes): void {
    /*
     * The default class to use for all routes
     *
     * The following route classes are supplied with CakePHP and are appropriate
     * to set as the default:
     *
     * - Route
     * - InflectedRoute
     * - DashedRoute
     *
     * If no call is made to `Router::defaultRouteClass()`, the class used is
     * `Route` (`Cake\Routing\Route\Route`)
     *
     * Note that `Route` does not do any inflections on URLs which will result in
     * inconsistently cased URLs when used with `{plugin}`, `{controller}` and
     * `{action}` markers.
     */
    $routes->setRouteClass(DashedRoute::class);
//    //
//    $routes->post('/ndis-goals/toggle-dashboard/:id', [
//        'controller' => 'NdisGoals', 'action' => 'toggleDashboard'
//    ])->setPass(['id']);

//    $routes->connect('/activities/calendar', ['controller' => 'Activities', 'action' => 'calendar']);
    $routes->connect('/activities/sw-feed',  ['controller' => 'Activities', 'action' => 'swFeed', '_ext' => 'json']);

    $routes->connect(
        '/activities/update-status/:id',
        ['controller' => 'Activities', 'action' => 'updateStatus']
    )->setPass(['id'])->setMethods(['POST']);

    $routes->scope('/', function (RouteBuilder $builder): void {
        /*
         * Here, we are connecting '/' (base path) to a controller called 'Pages',
         * its action called 'display', and we pass a param to select the view file
         * to use (in this case, templates/Pages/home.php)...
         */
//        $builder->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);
//        $builder->connect('/home', ['controller' => 'Pages', 'action' => 'display', 'home']);
        $builder->connect('/',     ['controller' => 'Pages', 'action' => 'home']);
        $builder->connect('/home', ['controller' => 'Pages', 'action' => 'home']);
        $builder->connect('/login',  ['controller' => 'Accounts', 'action' => 'login']);
        $builder->connect('/logout', ['controller' => 'Accounts', 'action' => 'logout']);

        /*
         * ...and connect the rest of 'Pages' controller's URLs.
         */
        $builder->connect('/pages/*', 'Pages::display');

        // Forgot-password page
        $builder->connect('/forgot-password', 'Accounts::forgotPassword');
        // Reset with token in URL path
        $builder->connect(
            '/reset-password/{token}',
            ['controller' => 'Accounts', 'action' => 'resetPassword']
        )->setPass(['token'])
            ->setPatterns(['token' => '[0-9a-f]{64}']);

        //Support worker adds a goal for a specific participant
        $builder->connect(
            '/participants/{participant_id}/goals/add',
            ['controller' => 'NdisGoals', 'action' => 'add']
        )
            ->setPass(['participant_id'])
            ->setPatterns(['participant_id' => '\d+']);

        // ---------- GuardiansParticipants: typeahead ----------
        $builder->connect(
            '/guardians-participants/typeahead-guardians',
            ['controller' => 'GuardiansParticipants', 'action' => 'typeaheadGuardians']
        )->setMethods(['GET']);

        $builder->connect(
            '/guardians-participants/typeahead-participants',
            ['controller' => 'GuardiansParticipants', 'action' => 'typeaheadParticipants']
        )->setMethods(['GET']);

        // ---------- GuardiansParticipants: AJAX write endpoints ----------
        // POST /guardians-participants/add-link  → GuardiansParticipants::addLink
        $builder->connect(
            '/guardians-participants/add-link',
            ['controller' => 'GuardiansParticipants', 'action' => 'addLink']
        )->setMethods(['POST']);

        // POST/DELETE /guardians-participants/unlink → GuardiansParticipants::unlink
        $builder->connect(
            '/guardians-participants/unlink',
            ['controller' => 'GuardiansParticipants', 'action' => 'unlink']
        )->setMethods(['POST', 'DELETE']);
        $builder->connect(
            '/guardian/recent-updates',
            ['controller' => 'Pages', 'action' => 'recentUpdates']
        );

        $builder->connect('/activities/add-shift-note/{id}', ['controller'=>'Activities','action'=>'addShiftNote'])->setPass(['id']);




        /*
         * Connect catchall routes for all controllers.
         *
         * The `fallbacks` method is a shortcut for
         *
         * ```
         * $builder->connect('/{controller}', ['action' => 'index']);
         * $builder->connect('/{controller}/{action}/*', []);
         * ```
         *
         * It is NOT recommended to use fallback routes after your initial prototyping phase!
         * See https://book.cakephp.org/5/en/development/routing.html#fallbacks-method for more information
         */
        $builder->fallbacks();
    });

    /*
     * If you need a different set of middleware or none at all,
     * open new scope and define routes there.
     *
     * ```
     * $routes->scope('/api', function (RouteBuilder $builder): void {
     *     // No $builder->applyMiddleware() here.
     *
     *     // Parse specified extensions from URLs
     *     // $builder->setExtensions(['json', 'xml']);
     *
     *     // Connect API actions here.
     * });
     * ```
     */
};
