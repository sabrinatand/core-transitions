<?php
declare(strict_types=1);

namespace App\Controller;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenTime;
use Cake\Mailer\Mailer;
use Cake\Routing\Router;
use Cake\Validation\Validator;
use Cake\Http\Cookie\Cookie;
use Cake\Cache\Cache;
use Cake\Datasource\Exception\RecordNotFoundException;
use App\Model\Table\AccountsTable;
use Authorization\Exception\ForbiddenException;

class AccountsController extends AppController
{
    protected AccountsTable $Accounts;

    public function initialize(): void
    {
        parent::initialize();
        $this->Accounts = $this->fetchTable('Accounts');


        //Disabled FormProtection
//        if ($this->components()->has('FormProtection')) {
//            $this->FormProtection->setConfig('unlockedFields', ['g-recaptcha-response']);
//            $this->FormProtection->setConfig('unlockedActions', ['login','logout','forgotPassword','resetPassword']);
//        }

        $this->loadComponent('Recaptcha');
        $this->loadComponent('Flash');
        $this->viewBuilder()->setHelpers(['Url']);
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->addUnauthenticatedActions(['forgotPassword', 'resetPassword', 'login']);
    }

    /** List accounts */
    public function index()
    {
        $roleFilter = strtolower((string)$this->request->getQuery('role', 'all'));
        $q          = trim((string)$this->request->getQuery('q', ''));
        $status     = $this->request->getQuery('status', 'all'); // all|active|inactive
        $sortBy     = $this->request->getQuery('sort_by', '');   // custom dropdown
        $sort       = $this->request->getQuery('sort');          // paginator links (?sort=...)
        $direction  = $this->request->getQuery('direction');     // (unused here; paginator uses it)

        $A = $this->Accounts;
        $query = $A->find();

        // Tab role filter
        $allowedRoles = ['admin','supportworker','participant','guardian'];
        if ($roleFilter !== 'all' && in_array($roleFilter, $allowedRoles, true)) {
            $query->where([$A->aliasField('role') => $roleFilter]);
        }

        // Active / Inactive filter
        if ($status === 'active') {
            $query->where([$A->aliasField('is_active') => true]);
        } elseif ($status === 'inactive') {
            $query->where([$A->aliasField('is_active') => false]);
        }

        // Free-text search: first, last, full name, email
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';

            // CONCAT(first_name, ' ', last_name) safely via Cake expression
            $concat = $A->find()->func()->concat([
                $A->aliasField('first_name') => 'identifier',
                ' ',
                $A->aliasField('last_name')  => 'identifier',
            ]);

            $query->where(function ($exp) use ($like, $concat, $A) {
                return $exp->or([
                    $A->aliasField('first_name') . ' LIKE' => $like,
                    $A->aliasField('last_name')  . ' LIKE' => $like,
                    $A->aliasField('email')      . ' LIKE' => $like,
                    $exp->like($concat, $like), // full name
                ]);
            });
        }

        // Sorting:
        // - If user clicked a header, paginator (?sort=&direction=) will handle it.
        // - Otherwise, apply our dropdown 'sort_by'.
        if (!$sort && $sortBy) {
            switch ($sortBy) {
                case 'name_asc':
                    $query->orderAsc($A->aliasField('first_name'))
                        ->orderAsc($A->aliasField('last_name'));
                    break;
                case 'name_desc':
                    $query->orderDesc($A->aliasField('first_name'))
                        ->orderDesc($A->aliasField('last_name'));
                    break;
                case 'newest':
                    $query->orderDesc($A->aliasField('created'));
                    break;
                case 'oldest':
                    $query->orderAsc($A->aliasField('created'));
                    break;
            }
        }

        // Default pagination (10 per page, newest first)
        $this->paginate = $this->paginate + [
                'limit' => 10,
                'order' => [$A->aliasField('created') => 'DESC'],
            ];

        $accounts = $this->paginate($query);
        $this->set(compact('accounts', 'roleFilter', 'q'));
    }

    /** View account */
    /** View account */
    public function view($id = null)
    {
        // 1) 读取账户本体（保持你原来的 contain）
        $account = $this->Accounts->find()
            ->where([$this->Accounts->aliasField('id') => $id])
            ->contain(['Participants', 'ProgressUpdates'])
            ->first();

        if (!$account) {
            $this->Flash->error(__('Account not found.'));
            return $this->redirect('/');
        }

        // 2) 行级权限校验（保持你原有逻辑）
        $this->enforceCanViewAccount($account);

        // 3) 解析 query：优先 assignment_id，其次 participant_id
        $request        = $this->getRequest();
        $assignmentId   = (int)($request->getQuery('assignment_id') ?? 0);
        $participantIdQ = (int)($request->getQuery('participant_id') ?? 0);

        // 4) 尝试加载分配关系（pivot 表：participant_support_workers）
        $assignment       = null;
        $linkParticipant  = null;
        $assignedAt       = null;
        $updatedAt        = null;
        $linkIsActive     = null;

        // 取表
        $Links = $this->getTableLocator()->get('ParticipantSupportWorkers');

        // 构建基础查询（带上 Participant 便于页面显示）
        $baseQuery = $Links->find()
            ->contain(['Participants']) // 需要在 Table 里声明了 belongsTo('Participants')
            ->where([$Links->aliasField('account_id') => (int)$id]);

        if ($assignmentId > 0) {
            // 优先按主键精确命中
            $assignment = (clone $baseQuery)
                ->where([$Links->aliasField('id') => $assignmentId])
                ->first();
        } elseif ($participantIdQ > 0) {
            // 退化为：同一账号 + 指定 participant 的最近一条（以 modified 降序）
            $assignment = (clone $baseQuery)
                ->where([$Links->aliasField('participant_id') => $participantIdQ])
                ->orderDesc($Links->aliasField('modified'))
                ->first();
        }

        if ($assignment) {
            $linkParticipant = $assignment->participant ?? null;
            $assignedAt      = $assignment->created ?? null;   // “被分配时间”
            $updatedAt       = $assignment->modified ?? null;  // “最近更新时间”

            // 计算是否仍然有效：无结束日或结束日 >= 今天
            try {
                $today = new \DateTimeImmutable('today');
            } catch (\Throwable $e) {
                $today = new \DateTimeImmutable();
            }
            $endDate = $assignment->end_date ?? null; // 如果表里叫别的名字请改成相应字段
            if ($endDate instanceof \DateTimeInterface) {
                $end = \DateTimeImmutable::createFromInterface($endDate);
                $linkIsActive = ($end === null) || ($end >= $today);
            } elseif (empty($endDate)) {
                $linkIsActive = true;
            } else {
                // 兜底解析字符串
                try {
                    $end = new \DateTimeImmutable((string)$endDate);
                    $linkIsActive = $end >= $today;
                } catch (\Throwable $e) {
                    $linkIsActive = null; // 无法判断
                }
            }
        }

        // 5) 传给视图
        $this->set(compact(
            'account',
            'assignment',
            'assignedAt',
            'updatedAt',
            'linkParticipant',
            'linkIsActive'
        ));
    }



    /** Login */
    public function login()
    {
        $this->request->allowMethod(['get', 'post']);
        $preResult = $this->Authentication->getResult();
        if (!$this->request->is('post') && $preResult && $preResult->isValid()) {
            return $this->redirect('/');
        }

        $loginEntity = $this->Accounts->newEmptyEntity();
        $this->set(compact('loginEntity'));

        if (!$this->request->is('post')) {
            return;
        }

        $post = $this->request->getData();
        $validator = new Validator();
        $validator->requirePresence('email', true)
            ->notEmptyString('email', 'Email is required.')
            ->email('email', false, 'Please enter a valid email address.');
        $validator->requirePresence('password', true)
            ->notEmptyString('password', 'Password is required.');

        $errors = $validator->validate($post);
        if ($errors) {
            $loginEntity->set($post);
            $loginEntity->setErrors($errors);
            $this->Flash->error(__('Please fix the errors and try again.'));
            return;
        }

        try {
            $recaptchaOk = $this->Recaptcha->verify();
        } catch (\Throwable $e) {
            $recaptchaOk = false;
        }
        if (!$recaptchaOk) {
            $this->Flash->error(__('Please verify that you are not a robot.'));
            return;
        }

        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $identity = $this->Authentication->getIdentity();
            if (empty($identity->get('is_active'))) {
                $this->Authentication->logout();
                $this->Flash->error(__('Your account is inactive. Please contact the admin.'));
                return $this->redirect(['action' => 'login']);
            }
            $redirect = $this->request->getQuery('redirect');
            $useRedirect = is_string($redirect) && strlen($redirect) > 0 && $redirect[0] === '/';
            return $this->redirect($useRedirect ? $redirect : '/');
        }

        $this->Flash->error(__('Invalid email or password'));
    }

    /** Logout */
    public function logout()
    {
        $this->request->allowMethod(['post']);
        $this->Authentication->logout();
        $this->getRequest()->getSession()->destroy();

        foreach (['remember_me', 'identity'] as $name) {
            $cookie = (new Cookie($name, ''))->withPath('/')->withExpired();
            $this->response = $this->response->withCookie($cookie);
        }

        $this->response = $this->response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Expires', '0');

        return $this->redirect('/login');
    }

    /** Add account */
    public function add()
    {
        $account = $this->Accounts->newEmptyEntity();

        $fromParticipants = ($this->request->getQuery('from') === 'participants');

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($fromParticipants) {
                $data['role'] = 'participant';
            }

            $data['role'] = strtolower(trim((string)($data['role'] ?? '')));
            $data['is_active'] = array_key_exists('is_active', $data) ? (bool)$data['is_active'] : true;

            $isParticipant = ($data['role'] === 'participant');

            if ($isParticipant) {
                $data['participant'] = array_merge($data['participant'] ?? [], [
                    'first_name' => $data['first_name'] ?? null,
                    'last_name'  => $data['last_name']  ?? null,
                ]);
            } else {
                unset($data['participant']);
            }

            $account = $this->Accounts->patchEntity(
                $account,
                $data,
                ['associated' => $isParticipant ? ['Participants'] : []]
            );

            if ($this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));

                if ($fromParticipants) {
                    return $this->redirect(['controller' => 'Participants', 'action' => 'index']);
                }

                return $this->redirect(['action' => 'index']);
            }

            $errors = $account->getErrors();
            if (!empty($errors)) {
                $pretty = function ($errs) use (&$pretty) {
                    $messages = [];
                    foreach ($errs as $field => $val) {
                        if (is_array($val)) {
                            $child = $pretty($val);
                            if ($child) $messages[] = is_string($field) ? "{$field}: {$child}" : $child;
                        } else {
                            $messages[] = (string)$val;
                        }
                    }
                    return implode('; ', $messages);
                };
                $this->Flash->error(__('The account could not be saved: {0}', $pretty($errors)));
            } else {
                $this->Flash->error(__('The account could not be saved. Please, try again.'));
            }
        }

        $this->set(compact('account', 'fromParticipants'));
    }

    /** Edit account */
    public function edit($id = null)
    {
        $account = $this->Accounts->get($id);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['role'] = $account->role;

            if (empty($data['password'])) {
                unset($data['password'], $data['confirm_password']);
            }

            $account = $this->Accounts->patchEntity($account, $data);
            if (!$account->getErrors() && $this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The account could not be saved. Please, try again.'));
        }
        $this->set(compact('account'));
    }

    /** Delete account */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        try {
            $account = $this->Accounts->get($id);
            if (!empty($account->is_super_admin)) {
                $this->Flash->error(__('Super Admin cannot be deleted.'));
            } elseif ($this->Accounts->delete($account)) {
                $this->Flash->success(__('The account has been deleted.'));
            } else {
                $this->Flash->error(__('The account could not be deleted.'));
            }
        } catch (RecordNotFoundException $e) {
            $this->Flash->error(__('Account not found.'));
        } catch (\PDOException $e) {
            $this->Flash->error(__('This account is linked to other records and cannot be deleted.'));
        }
        return $this->redirect(['action' => 'index']);
    }

    /** Toggle active/inactive */
    public function toggleActive($id)
    {
        $this->request->allowMethod(['post']);
        $account = $this->Accounts->get($id);
        $account->is_active = !$account->is_active;

        if ($this->Accounts->save($account)) {
            $this->Flash->success(__('Account #{0} is now {1}.', $id, $account->is_active ? 'Active' : 'Inactive'));
        } else {
            $this->Flash->error(__('Failed to update active state for Account #{0}.', $id));
        }
        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    /** Forgot password */
    public function forgotPassword()
    {
        $this->request->allowMethod(['get', 'post']);

        // Entity for form binding + error display (like login)
        $forgotEntity = $this->Accounts->newEmptyEntity();
        $this->set(compact('forgotEntity'));

        if (!$this->request->is('post')) {
            return;
        }

        $post = $this->request->getData();

        // --- Server-side validation (mirror login email rules) ---
        $validator = new Validator();
        $validator->requirePresence('email', true)
            ->notEmptyString('email', 'Email is required.')
            ->email('email', false, 'Please enter a valid email address.');

        $errors = $validator->validate($post);
        if ($errors) {
            $forgotEntity->set($post);
            $forgotEntity->setErrors($errors);
            $this->Flash->error(__('Please fix the errors and try again.'));
            return;
        }

        // --- reCAPTCHA check (same behaviour as login) ---
        try {
            $recaptchaOk = $this->Recaptcha->verify();
        } catch (\Throwable $e) {
            $recaptchaOk = false;
        }

        if (!$recaptchaOk) {
            $this->Flash->error(__('Please verify that you are not a robot.'));
            // keep user on the same page with their email + errors
            return;
        }

        // --- Normal forgot-password flow ---
        $email = strtolower(trim((string)$post['email']));
        $this->Flash->success(__('If your email is registered, a reset link has been sent.'));

        $account = $this->Accounts->find()->where(['email' => $email])->first();
        if (!$account) {
            return $this->redirect(['action' => 'login']);
        }

        $token = bin2hex(random_bytes(32));
        $account->reset_token        = $token;
        $account->reset_token_expiry = new FrozenTime('+15 minutes');
        $this->Accounts->save($account);

        $resetLink = Router::url(
            ['controller' => 'Accounts', 'action' => 'resetPassword', 'token' => $token],
            true
        );

        $mailer = new Mailer('default');
        $mailer->setTo($account->email)
            ->setSubject('Password Reset Request')
            ->setEmailFormat('html')
            ->setViewVars(['account' => $account, 'resetLink' => $resetLink])
            ->viewBuilder()->setTemplate('password_reset');
        $mailer->deliver();

        return $this->redirect(['action' => 'login']);
    }

    /** Reset password */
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

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $account = $this->Accounts->patchEntity($account, $data, ['validate' => 'passwordReset']);
            if (!$account->getErrors() && $this->Accounts->save($account)) {
                $account->reset_token = null;
                $account->reset_token_expiry = null;
                $this->Accounts->save($account);
                $this->Flash->success(__('Password reset successfully.'));
                return $this->redirect(['action' => 'login']);
            }
            $this->Flash->error(__('Please fix the errors and try again.'));
        }

        $this->set(compact('account'));
        $this->set('expired', false);
        return $this->render('reset_password');
    }

    /**
     * Progressive backoff schedule (fail counts → cooldown seconds).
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


    /**
     * Row-level guard for AccountsController::view
     * - Admin: full access
     * - Support worker: ONLY participant accounts they are actively assigned to today
     * - Everyone else: deny (ACL should have already blocked)
     *
     * Throws ForbiddenException (no args) so AuthorizationRedirectMiddleware redirects to "/".
     */
    private function enforceCanViewAccount(object $account): void
    {
        $u    = $this->request->getAttribute('identity');
        $role = strtolower((string)($u?->get('role') ?? ''));

        if ($role === 'admin') {
            return;
        }

        if ($role === 'supportworker') {
            // Only participant accounts are visible to SWs
            if (strtolower((string)($account->role ?? '')) !== 'participant') {
                throw new ForbiddenException();
            }

            // Actively assigned today? (by viewer's account_id to participant account_id)
            /** @var \App\Service\Access\AssignmentAccess $aa */
            $aa = new \App\Service\Access\AssignmentAccess();
            $viewerAccountId = (int)($u?->get('id') ?? 0);
            $targetParticipantAccountId = (int)($account->id ?? 0);

            if ($aa->isAssignedTodayByAccount($viewerAccountId, $targetParticipantAccountId)) {
                return;
            }

            throw new ForbiddenException();
        }

        // Any other role that slipped past ACL → deny
        throw new ForbiddenException();
    }

}
