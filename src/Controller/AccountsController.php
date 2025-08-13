<?php
declare(strict_types=1);

namespace App\Controller;
use Authentication\PasswordHasher\DefaultPasswordHasher;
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

    public function beforeFilter(\Cake\Event\EventInterface $event)
    {
        parent::beforeFilter($event);

      //  $this->Authentication->addUnauthenticatedActions(['add','index','delete','toggleActive','view']);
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

        if ($this->request->is('post')) {
            if (!$this->Recaptcha->verify()) {
                $this->Flash->error(__('Please verify that you are not a robot.'));
                return;
            }

            $result = $this->Authentication->getResult();
            if ($result && $result->isValid()) {
                $identity = $this->Authentication->getIdentity();

                if (empty($identity->get('is_active'))) {
                    $this->Authentication->logout();
                    $this->Flash->error(__('Your account is inactive. Please contact the admin (phone:0403333333 or email: admin@gmail.com).'));
                    return $this->redirect(['action' => 'login']);
                }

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

                $role = (string)$identity->get('role');
                return $this->redirect($this->targetByRole($role));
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
        $this->Authentication->logout();
        return $this->redirect('/login');
    }

    private function targetByRole(string $role): array
    {
        return match (strtolower($role)) {
            'admin'         => ['controller' => 'Pages', 'action' => 'display', 'home_admins'],
            'guardian'      => ['controller' => 'Pages', 'action' => 'display', 'home_guardians'],
            'participant'   => ['controller' => 'Pages', 'action' => 'display', 'home_participants'],
            'supportworker' => ['controller' => 'Pages', 'action' => 'display', 'home_supportWorkers'],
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
            $account = $this->Accounts->patchEntity($account, $this->request->getData());
            //use hash
            if (!empty($account->password)) {
                $hasher = new DefaultPasswordHasher();
                $account->password = $hasher->hash($account->password);
            }
            if ($this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The account could not be saved. Please, try again.'));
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
        if ($this->request->is(['patch', 'post', 'put'])) {
            $account = $this->Accounts->patchEntity($account, $this->request->getData());
            //hash
            if (!empty($account->password)) {
                $hasher = new DefaultPasswordHasher();
                $account->password = $hasher->hash($account->password);
            } else {
                unset($account->password);
            }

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

}
