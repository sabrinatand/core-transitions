<?php
declare(strict_types=1);

namespace App\Controller;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenTime;
use Cake\Mailer\Mailer;
use Cake\Routing\Router;
use Cake\ORM\Entity;
use Cake\Validation\Validator;
use Cake\Http\Cookie\Cookie;
use Cake\Cache\Cache;

use App\Model\Table\AccountsTable;

/**
 * Accounts Controller
 *
 * @property \App\Model\Table\AccountsTable $Accounts
 */
class AccountsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    protected AccountsTable $Accounts;

    public function initialize(): void
    {
        parent::initialize();
        $this->Accounts = $this->fetchTable('Accounts');
        if ($this->components()->has('FormProtection')) {
            $this->FormProtection->setConfig('unlockedFields', array_unique(array_merge(
                (array)$this->FormProtection->getConfig('unlockedFields'),
                ['g-recaptcha-response']
            )));
            $this->FormProtection->setConfig('unlockedActions', array_unique(array_merge(
                (array)$this->FormProtection->getConfig('unlockedActions'),
                ['login','logout','forgotPassword','resetPassword']
            )));
        }
        $this->loadComponent('Recaptcha');
        $this->loadComponent('Flash');
        $this->viewBuilder()->setHelpers(['Url']);
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->addUnauthenticatedActions(['forgotPassword', 'resetPassword', 'login']);

    }
    public function index()
    {
        $roleFilter = strtolower((string)$this->request->getQuery('role', 'all'));
        $q          = trim((string)$this->request->getQuery('q', ''));

        $query = $this->Accounts->find();

        $allowedRoles = ['admin','supportworker','participant','guardian'];
        if ($roleFilter !== 'all' && in_array($roleFilter, $allowedRoles, true)) {
            $query->where(['Accounts.role' => $roleFilter]);
        }

        if ($q !== '') {
            $query->where(['Accounts.email LIKE' => "%{$q}%"]);
        }

        $query->orderByDesc('Accounts.created');

        $accounts = $this->paginate($query);

        $this->set(compact('accounts', 'roleFilter', 'q'));
    }

    /**
     * View method
     *
     * @param string|null $id Account id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $account = $this->Accounts->get($id, contain: ['Admins', 'Guardians', 'Participants', 'SupportWorkers', 'Photos', 'ProgressUpdates']);
        $this->set(compact('account'));
    }


    public function login()
    {
        $this->request->allowMethod(['get', 'post']);

        // If already authenticated, bounce to home
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            return $this->redirect('/');
        }

        // Unlock reCAPTCHA field for FormProtection
        if ($this->components()->has('FormProtection')) {
            $this->FormProtection->setConfig('unlockedFields', ['g-recaptcha-response']);
        }

        // Provide entity so form errors render
        $loginEntity = $this->Accounts->newEmptyEntity();
        $this->set(compact('loginEntity'));

        if (!$this->request->is('post')) {
            return;
        }

        // 1) Basic input validation
        $validator = new \Cake\Validation\Validator();
        $validator
            ->requirePresence('email', true)
            ->notEmptyString('email', 'Email is required.')
            ->maxLength('email', 100, 'Email must be 100 characters or fewer.')
            ->email('email', false, 'Please enter a valid email address.');
        $validator
            ->requirePresence('password', true)
            ->notEmptyString('password', 'Password is required.');

        $data   = $this->request->getData();
        $errors = $validator->validate($data);

        if ($errors) {
            $loginEntity = $this->Accounts->newEmptyEntity();
            $loginEntity->set($data);
            $loginEntity->setErrors($errors);
            $this->set(compact('loginEntity'));
            $this->Flash->error(__('Please fix the errors and try again.'));
            return;
        }

        // Normalized identifiers for throttling
        $email = $this->normEmail($data['email'] ?? '');
        $ip    = (string)$this->request->clientIp();

        // 2) Throttle keys
        $accKey   = 'acc:' . sha1($email);
        $lockKey  = 'acc_lock:' . sha1($email);
        $ipKey    = 'ip:' . sha1($ip);
        $ipLock   = 'ip_lock:' . sha1($ip);

        // 3) Check existing locks
        $now        = time();
        $accLocked  = (int)(Cache::read($lockKey, 'auth_throttle') ?: 0);
        $ipLocked   = (int)(Cache::read($ipLock, 'auth_throttle') ?: 0);

        if ($ipLocked > $now) {
            $mins = ceil(($ipLocked - $now) / 60);
            $this->Flash->error(__('Too many attempts from your network. Try again in {0} minute(s).', $mins));
            return;
        }
        if ($accLocked > $now) {
            $mins = ceil(($accLocked - $now) / 60);
            $this->Flash->error(__('Too many failed logins for this account. Try again in {0} minute(s).', $mins));
            return;
        }

        // 4) reCAPTCHA
        if (!$this->Recaptcha->verify()) {
            // Count as failed attempt
            $accFails = (int)(Cache::read($accKey, 'auth_throttle') ?: 0);
            $ipFails  = (int)(Cache::read($ipKey,  'auth_throttle') ?: 0);
            Cache::write($accKey, $accFails + 1, 'auth_throttle');
            Cache::write($ipKey,  $ipFails + 1,  'auth_throttle');

            $cooldown = $this->lockoutCooldown($accFails + 1);
            if ($cooldown > 0) {
                Cache::write($lockKey, $now + $cooldown, 'auth_throttle');
            }
            if (($ipFails + 1) >= 20) {
                Cache::write($ipLock, $now + 300, 'auth_throttle'); // 5 min
            }

            $this->Flash->error(__('Please verify that you are not a robot.'));
            return;
        }

        // 5) Authenticate
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $identity = $this->Authentication->getIdentity();

            if (empty($identity->get('is_active'))) {
                $this->Authentication->logout();
                $this->Flash->error(__('Your account is inactive. Please contact the admin (phone:0403333333 or email: admin@gmail.com).'));
                return $this->redirect(['action' => 'login']);
            }

            // Clear throttle state
            Cache::delete($accKey,  'auth_throttle');
            Cache::delete($lockKey, 'auth_throttle');
            Cache::delete($ipKey,   'auth_throttle');
            Cache::delete($ipLock,  'auth_throttle');

            // Safe redirect param?
            $redirect = $this->request->getQuery('redirect');
            $useRedirect = is_string($redirect)
                && strlen($redirect) > 0
                && $redirect[0] === '/'
                && $redirect !== '/'
                && stripos($redirect, '/accounts/login') !== 0
                && stripos($redirect, '/users/login') !== 0;

            return $this->redirect($useRedirect ? $redirect : '/');
        }

        // 6) Auth failed -> increment counters
        $accFails = (int)(Cache::read($accKey, 'auth_throttle') ?: 0) + 1;
        $ipFails  = (int)(Cache::read($ipKey,  'auth_throttle') ?: 0) + 1;
        Cache::write($accKey, $accFails, 'auth_throttle');
        Cache::write($ipKey,  $ipFails,  'auth_throttle');

        $cooldown = $this->lockoutCooldown($accFails);
        if ($cooldown > 0) {
            Cache::write($lockKey, $now + $cooldown, 'auth_throttle');
        }
        if ($ipFails >= 20) {
            Cache::write($ipLock, $now + 300, 'auth_throttle'); // 5 min
        }

        // Optional: inactive message if email exists but inactive
        $emailStr = (string)$this->request->getData('email');
        if ($emailStr !== '') {
            $user = $this->fetchTable('Accounts')
                ->find()
                ->select(['id', 'is_active'])
                ->where(['email' => $emailStr])
                ->first();
            if ($user && empty($user->is_active)) {
                $this->Flash->error(__('Your account is inactive. Please contact the admin (phone:0403333333 or email: admin@gmail.com).'));
                return;
            }
        }

        $this->Flash->error(__('Invalid email or password'));
        return;
    }




    public function logout()
    {
        $this->request->allowMethod(['post']);

        // Log current cookies so we can see what exists
        \Cake\Log\Log::debug('Logout cookies: ' . json_encode(array_keys($this->request->getCookieParams())));

        // Clear identity+session
        $this->Authentication->logout();
        $this->getRequest()->getSession()->destroy();

        // Expire any remember-me/auth cookies (adjust names to your config)
        $names = ['remember_me', 'RememberMe', 'CookieAuth', 'identity'];
        $paths = ['/', '/team009-app_fit3048']; // include your base path
        foreach ($names as $name) {
            foreach ($paths as $path) {
                $cookie = (new Cookie($name, ''))
                    ->withPath($path)
                    ->withExpired();
                $this->response = $this->response->withCookie($cookie);
            }
        }

        // No-cache so back/refresh doesn’t show a cached signed-in page
        $this->response = $this->response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Expires', '0');

        return $this->redirect('/login');
    }


    private function targetByRole(string $role): array
    {
        return match (strtolower($role)) {
            'admin'         => ['controller' => 'Pages', 'action' => 'display', 'home_admins'],
            'guardian'      => ['controller' => 'Pages', 'action' => 'display', 'home_guardians'],
            'participant'   => ['controller' => 'Pages', 'action' => 'display', 'home_participants'],
            'supportworker' => ['controller' => 'Pages', 'action' => 'display', 'home_supportworkers'],
            default         => ['controller' => 'Pages', 'action' => 'display', 'home'],
        };
    }


    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $account = $this->Accounts->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $role = strtolower((string)($data['role'] ?? ''));

            $map = [
                'participant'   => ['alias' => 'Participants',   'prop' => 'participant'],
                'guardian'      => ['alias' => 'Guardians',      'prop' => 'guardian'],
                'supportworker' => ['alias' => 'SupportWorkers', 'prop' => 'support_worker'],
                'admin'         => ['alias' => 'Admins',         'prop' => 'admin'],
            ];

            $associated = [];
            if (isset($map[$role])) {
                $prop  = $map[$role]['prop'];
                $alias = $map[$role]['alias'];
                $associated[] = $alias;


                if (!array_key_exists($prop, $data)) {
                    $data[$prop] = [];
                }
            }

            $account = $this->Accounts->patchEntity($account, $data, [
                'associated' => $associated
            ]);

            if ($account->hasErrors()) {
                $this->Flash->error(__('Please fix the errors below. The account can not be created.'));
            } else {
                if ($this->Accounts->save($account, ['associated' => $associated])) {
                    $this->Flash->success(__('The account has been saved.'));
                    return $this->redirect(['action' => 'index']);
                }
                $this->Flash->error(__('The account could not be saved. Please, try again.'));
            }
        }
        $this->set(compact('account'));
    }



    /**
     * Edit method
     *
     * @param string|null $id Account id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $account = $this->Accounts->get($id, contain: []);
        if ($this->request->is(['patch','post','put'])) {
            $data = $this->request->getData();
            if (empty($data['password'])) {
                unset($data['password']);
            }
            $account = $this->Accounts->patchEntity($account, $data);
            if ($this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The account could not be saved. Please, try again.'));
        }
        $this->set(compact('account'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Account id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $account = $this->Accounts->get($id);

        if (!empty($account->is_super_admin)) {
            $this->Flash->error(__('Super Admin cannot be deleted.'));
            return $this->redirect(['action' => 'index']);
        }

        if ($this->Accounts->delete($account)) {
            $this->Flash->success(__('The account has been deleted.'));
        } else {
            $this->Flash->error(__('The account could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }


    public function toggleActive($id)
    {
        $this->request->allowMethod(['post']);
        $account = $this->Accounts->get($id);
        $account->is_active = (int)!$account->is_active;

        if ($this->Accounts->save($account)) {
            $this->Flash->success(__('Account #{0} is now {1}.', $id, $account->is_active ? 'Active' : 'Inactive'));
        } else {
            $this->Flash->error(__('Failed to update active state for Account #{0}.', $id));
        }
        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    public function forgotPassword()
    {
        if ($this->request->is('post')) {
            // 1) reCAPTCHA first
            if (!$this->Recaptcha->verify()) {
                $this->Flash->error(__('reCAPTCHA verification failed. Please try again.'));
                return $this->redirect(['action' => 'forgotPassword']);
            }

            // 2) Honeypot (silent success if filled)
            $honeypot = trim((string)$this->request->getData('website', ''));
            if ($honeypot !== '') {
                $this->Flash->success(__('If your email is registered, a reset link has been sent.'));
                return $this->redirect(['action' => 'login']);
            }

            // 3) Strict server-side validation (aligns with Add Account + Login)
            $validator = new \Cake\Validation\Validator();
            $validator
                ->requirePresence('email', true)
                ->notEmptyString('email', __('Please enter your email.'))
                ->maxLength('email', 100, __('Email must be 100 characters or fewer.'))
                ->add('email', 'notWhitespaceOnly', [
                    'rule' => fn($v) => trim((string)$v) !== '',
                    'message' => __('Please enter your email.'),
                ])
                ->add('email', 'validFormat', [
                    'rule' => fn($v) => (bool)preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\.[a-z]{2,}$/i', (string)$v),
                    'message' => __('Please enter a valid email address.'),
                    'last' => true,
                ])
                ->email('email', false, __('Please enter a valid email address.'));

            $data = $this->request->getData();
            $errors = $validator->validate($data);
            if ($errors) {
                $this->Flash->error(__('Please enter a valid email address.'));
                return $this->redirect(['action' => 'forgotPassword']);
            }

            // 4) Normalize identifiers and apply cache-based throttle
            $email = $this->normEmail((string)$data['email']);
            $ip    = (string)$this->request->clientIp();
            $now   = time();

            $accKey = 'fp_acc:' . sha1($email); // per-account cooldown (5 min)
            $ipKey  = 'fp_ip:'  . sha1($ip);    // per-IP short cooldown (60s)

            $accTs = (int)(\Cake\Cache\Cache::read($accKey, 'auth_throttle') ?: 0);
            $ipTs  = (int)(\Cake\Cache\Cache::read($ipKey,  'auth_throttle') ?: 0);

            // Always generic success (no enumeration)
            $this->Flash->success(__('If your email is registered, a reset link has been sent.'));

            // 5) Enforce cooldowns
            if ($accTs > $now - 300 || $ipTs > $now - 60) {
                return $this->redirect(['action' => 'login']);
            }

            // 6) Lookup account AFTER throttle check
            $account = $this->Accounts->find()->where(['email' => $email])->first();
            if (!$account) {
                // still stamp cooldowns to slow enumeration
                \Cake\Cache\Cache::write($accKey, $now, 'auth_throttle');
                \Cake\Cache\Cache::write($ipKey,  $now, 'auth_throttle');
                return $this->redirect(['action' => 'login']);
            }

            // 7) Issue token and send mail
            $token = bin2hex(random_bytes(32)); // 64 hex chars
            $account->reset_token = $token;
            $account->reset_token_expiry = new \Cake\I18n\FrozenTime('+15 minutes');
            $this->Accounts->save($account);

            $resetLink = \Cake\Routing\Router::url([
                'controller' => 'Accounts',
                'action' => 'resetPassword',
                'token' => $token,
            ], true);

            try {
                $mailer = new \Cake\Mailer\Mailer('default');
                $mailer->setTo($account->email)
                    ->setSubject('Password Reset Request')
                    ->setEmailFormat('html')
                    ->setViewVars(['account' => $account, 'resetLink' => $resetLink]);
                $mailer->viewBuilder()->setTemplate('password_reset')->setLayout('default');
                $mailer->deliver();
            } catch (\Throwable $e) {
                $this->log('Password reset email failed: ' . $e->getMessage(), 'error');
            }

            // 8) Stamp cooldowns after sending
            \Cake\Cache\Cache::write($accKey, $now, 'auth_throttle');
            \Cake\Cache\Cache::write($ipKey,  $now, 'auth_throttle');

            return $this->redirect(['action' => 'login']);
        }

        $this->set('title', 'Forgot password');
        return $this->render('forgot_password');
    }


    public function resetPassword(?string $token = null)
    {
        if (!$token) {
            $this->Flash->error(__('Invalid password reset link.'));
            return $this->redirect(['action' => 'forgotPassword']);
        }

        $account = $this->Accounts->find()
            ->where(['reset_token' => $token])
            ->andWhere(['reset_token_expiry >=' => FrozenTime::now()])
            ->first();

        if (!$account) {
            $this->set('expired', true);
            return $this->render('reset_password');
        }

        // Pass expiry time to view for countdown
        if ($account->reset_token_expiry) {
            $this->set('expiryTime', $account->reset_token_expiry->toIso8601String());
        }

        if ($this->request->is(['post','put','patch'])) {
            $data = $this->request->getData();

            // Bind + validate via table rules (shows inline errors in the view)
            $account = $this->Accounts->patchEntity($account, $data, [
                'validate' => 'passwordReset',
                'accessibleFields' => ['password' => true],
            ]);

            if (!$account->getErrors() && $this->Accounts->save($account)) {
                // Invalidate token after successful reset
                $account->reset_token = null;
                $account->reset_token_expiry = null;
                $this->Accounts->save($account);

                $this->Flash->success(__('Password reset successfully, please login.'));
                return $this->redirect(['action' => 'login']);
            }

            // Re-render with field errors
            $this->Flash->error(__('Please fix the errors and try again.'));
        }

        // Bind entity so FormHelper can render errors
        $this->set(compact('account'));
        $this->set('expired', false);
        return $this->render('reset_password');
    }



    /**
     * Progressive backoff schedule (fail counts → cooldown seconds).
     * Tune to your audience; these values are gentle but protective.
     */
    private function lockoutCooldown(int $fails): int
    {
        $plan = [
            5  => 300,     // 5+ fails → 5 min
            8  => 900,     // 8+ fails → 15 min
            10 => 3600,    // 10+ fails → 1 hour
            15 => 86400,   // 15+ fails → 24 hours
        ];
        $cooldown = 0;
        foreach ($plan as $threshold => $seconds) {
            if ($fails >= $threshold) {
                $cooldown = $seconds;
            }
        }
        return $cooldown;
    }

    /** Normalize email for cache keys */
    private function normEmail(?string $email): string
    {
        return strtolower(trim((string)$email));
    }

}
