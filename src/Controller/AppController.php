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
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;
use Cake\I18n\FrozenDate;
use Cake\Controller\Controller;
use Cake\Event\EventInterface;
use Authorization\Exception\ForbiddenException;
use Authorization\Exception\AuthorizationRequiredException;
use Cake\Http\Exception\NotFoundException;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        //$this->loadComponent('FormProtection');
        $this->loadComponent('Authentication.Authentication');
        $this->loadComponent('Authorization.Authorization');
        $this->loadComponent('Flash');
        $this->loadComponent('Recaptcha.Recaptcha');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }
    public function beforeFilter(EventInterface $event): void
    {
        \Cake\Log\Log::debug(sprintf(
            'BF controller=%s action=%s',
            $this->request->getParam('controller'),
            $this->request->getParam('action')
        ));
        parent::beforeFilter($event);

        $id   = $this->request->getAttribute('identity');
        $role = $id ? strtolower((string)($id->get('role') ?? '')) : null;

        // Treat "public/guest/anonymous" as logged-out
        $isGuest = !$id || in_array($role ?? 'public', ['public', 'guest', 'anonymous'], true);

        \Cake\Log\Log::debug(sprintf(
            '[%s/%s] identity=%s role=%s isGuest=%s cookies=%s',
            strtolower((string)$this->request->getParam('controller')),
            strtolower((string)$this->request->getParam('action')),
            $id ? 'yes' : 'no',
            $role ?? '-',
            $isGuest ? 'yes' : 'no',
            implode(',', array_keys($this->request->getCookieParams()))
        ));

        // Public endpoints (NO authZ check, NO login required)
        // Include Pages so redirecting to "/" never loops.
        $public = [
            'accounts' => ['login', 'forgotpassword', 'resetpassword'],
            'pages' => ['display', 'home'], // allow "/" and /pages/*
            'ndisgoals' => ['toggledashboard'],
        ];

        $controller = strtolower((string)$this->request->getParam('controller'));
        $action = strtolower((string)$this->request->getParam('action'));

        if (isset($public[$controller]) && in_array($action, $public[$controller], true)) {
            $this->Authentication->addUnauthenticatedActions($public[$controller]);
            $this->Authorization->skipAuthorization();
            return;
        }

        // Guest / logged-out user hitting a non-public route
        // => pretend it doesn't exist (404), so they can't discover controllers.
        if ($isGuest) {
            $this->Authorization->skipAuthorization();
            throw new NotFoundException();
        }

        // Enforce ACL via RequestPolicy for everything else (no try/catch here)
        $this->Authorization->authorize($this->request, 'access');
//        try {
//            $this->Authorization->authorize($this->request, 'access');
//
//        } catch (AuthorizationRequiredException|ForbiddenException $e) {
//            \Cake\Log\Log::warning(sprintf(
//                'Forbidden [%s/%s] user=%s role=%s: %s',
//                $controller, $action, (string)$id->get('id'), $role, $e->getMessage()
//            ));
//
//            $event->stopPropagation();
//            $this->Flash->error(__('You are not allowed to access that page.'));
//            $this->redirect('/'); // safe because Pages/display is public (above)
//            return;
//        }
    }

    protected function currentSupportWorkerId(): ?int
    {
        // In this app, Support Workers are stored in the Accounts table.
        // So the "support worker id" we use in joins is the viewer's *account id*.
        $me = $this->request->getAttribute('identity');
        if (!$me || strtolower((string)$me->get('role')) !== 'supportworker') return null;

        // No DB lookup needed; identity->id is the Accounts.id for the SW.
        return (int)$me->get('id');
    }
    protected function assignedParticipantIds(): array
    {
        // Returns an array of participant *account ids* that are actively assigned today
        // to the current Support Worker (by their Accounts.id).
        $swAccountId = $this->currentSupportWorkerId();
        if (!$swAccountId) return [];

        $today = \Cake\I18n\FrozenDate::today();

        $rows = $this->fetchTable('ParticipantSupportWorkers')->find()
            ->select(['participant_id'])
            ->where([
                // IMPORTANT: your schema uses 'account_id' to reference the SW's Accounts.id
                'account_id'   => $swAccountId,
                'start_date <=' => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ])
            ->enableHydration(false)
            ->all();

        return array_column($rows->toArray(), 'participant_id');
    }
//Prevent cached pages after logout
    public function beforeRender(\Cake\Event\EventInterface $event): void
    {
        parent::beforeRender($event);

        if ($this->request->getAttribute('identity')) {
            $res = $this->getResponse()
                ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->withHeader('Pragma', 'no-cache')
                ->withHeader('Expires', '0');
            $this->setResponse($res);
        }
    }

}
