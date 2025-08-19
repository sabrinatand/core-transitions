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

    public function initialize(): void
    {
        parent::initialize();
        $this->Accounts = $this->fetchTable('Accounts');
        $this->loadComponent('Flash');
        $this->loadComponent('Recaptcha');
        $this->viewBuilder()->setHelpers(['Url']);
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->addUnauthenticatedActions(['forgotPassword', 'resetPassword', 'login']);

    }
    public function index()
    {
        $query = $this->Accounts->find();
        $accounts = $this->paginate($query);

        $this->set(compact('accounts'));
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

        // always provide an entity to the view so field errors render
        $loginEntity = $this->Accounts->newEmptyEntity();
        $this->set(compact('loginEntity'));

        if ($this->request->is('post')) {
            // Validate raw inputs first (email + password presence)
            $validator = new Validator();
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
                $loginEntity->set($data);           // prefill email field
                $loginEntity->setErrors($errors);   // show field errors
                $this->set(compact('loginEntity'));
                $this->Flash->error(__('Please fix the errors and try again.'));
                return;
            }
            // Captcha check
            if (!$this->Recaptcha->verify()) {
                $this->Flash->error(__('Please verify that you are not a robot.'));
                return;
            }

            $result = $this->Authentication->getResult();
            if ($result && $result->isValid()) {
                $identity = $this->Authentication->getIdentity();

                if (empty($identity->get('is_active'))) {
                    $this->Authentication->logout();
                    $this->Flash->error(__('Your account is inactive...'));
                    return $this->redirect(['action' => 'login']);
                }

                // honour ?redirect= if safe
                $redirect = $this->request->getQuery('redirect');
                $useRedirect = is_string($redirect)
                    && strlen($redirect) > 0
                    && $redirect[0] === '/'
                    && $redirect !== '/'
                    && stripos($redirect, '/accounts/login') !== 0
                    && stripos($redirect, '/users/login') !== 0;

                if ($useRedirect) {
                    return $this->redirect($redirect);
                }

                // Always land on "/" and let Pages::home choose the right template
                return $this->redirect('/');
            }


            $email = (string)$this->request->getData('email');
            if ($email !== '') {
                $user = $this->fetchTable('Accounts')
                    ->find()
                    ->select(['id', 'is_active'])
                    ->where(['email' => $email])
                    ->first();
                if ($user && empty($user->is_active)) {
                    $this->Flash->error(__('Your account is inactive. Please contact the admin (phone:0403333333 or email: admin@gmail.com).'));
                    return;
                }
            }

            $this->Flash->error(__('Invalid email or password'));
            return;
        }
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
            if (!$this->Recaptcha->verify()) {
                $this->Flash->error(__('reCAPTCHA verification failed. Please try again.'));
                return $this->redirect(['action' => 'forgotPassword']);
            }

            // accept 'email' (view) or legacy 'email_address'
            $raw = $this->request->getData('email') ?? $this->request->getData('email_address') ?? '';
            $email = is_array($raw) ? '' : trim($raw);

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $this->Flash->error(__('Please enter a valid email.'));
                return $this->redirect(['action' => 'forgotPassword']);
            }

            $account = $this->Accounts->find()->where(['email' => $email])->first();

            // Always return generic success to avoid enumeration
            $this->Flash->success(__('If your email is registered, a reset link has been sent.'));
            if (!$account) {
                return $this->redirect(['action' => 'login']);
            }

            // throttle re-requests within 5 minutes
            if ($account->reset_token_expiry !== null
                && $account->reset_token_expiry instanceof \DateTimeInterface
                && $account->reset_token_expiry > new FrozenTime('-5 minutes')) {
                return $this->redirect(['action' => 'login']);
            }

            $token = bin2hex(random_bytes(32)); // 64 hex chars
            $account->reset_token = $token;
            $account->reset_token_expiry = new FrozenTime('+15 minutes');
            $this->Accounts->save($account);

            $resetLink = Router::url([
                'controller' => 'Accounts',
                'action' => 'resetPassword',
                'token' => $token,
            ], true);

            try {
                $mailer = new Mailer('default');
                $mailer->setTo($account->email)
                    ->setSubject('Password Reset Request')
                    ->setEmailFormat('html')
                    ->setViewVars(['account' => $account, 'resetLink' => $resetLink]);
                $mailer->viewBuilder()->setTemplate('password_reset')->setLayout('default');
                $mailer->deliver();
            } catch (\Throwable $e) {
                $this->log('Password reset email failed: ' . $e->getMessage(), 'error');
            }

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

        if ($this->request->is(['post','put','patch'])) {
            $data = $this->request->getData();

            if (($data['password'] ?? '') !== ($data['confirm_password'] ?? '')) {
                $this->Flash->error(__('Passwords do not match. Please try again.'));
                return $this->redirect($this->request->getRequestTarget());
            }

            $account = $this->Accounts->patchEntity($account, $data, [
                'validate' => 'passwordReset',
                'accessibleFields' => ['password' => true],
            ]);

            if ($this->Accounts->save($account)) {
                $account->reset_token = null;
                $account->reset_token_expiry = null;
                $this->Accounts->save($account);

                $this->Flash->success(__('Password reset successfully, please login.'));
                return $this->redirect(['action' => 'login']);
            }

            $this->Flash->error(__('Password reset failed, please try again.'));
        }

        $this->set('expired', false);
        return $this->render('reset_password');
    }

}
