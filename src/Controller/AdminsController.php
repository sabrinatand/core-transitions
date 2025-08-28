<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Admins Controller
 *
 * @property \App\Model\Table\AdminsTable $Admins
 */
class AdminsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Admins->find()
            ->contain(['Accounts']);
        $admins = $this->paginate($query);

        $this->set(compact('admins'));
    }

    /**
     * View method
     *
     * @param string|null $id Admin id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $admin = $this->Admins->get($id, contain: ['Accounts']);
        $this->set(compact('admin'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $admin = $this->Admins->newEmptyEntity();
        if ($this->request->is('post')) {
            $admin = $this->Admins->patchEntity($admin, $this->request->getData());
            if ($this->Admins->save($admin)) {
                $this->Flash->success(__('The admin has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The admin could not be saved. Please, try again.'));
        }
        $accounts = $this->Admins->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('admin', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Admin id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $admin = $this->Admins->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $admin = $this->Admins->patchEntity($admin, $this->request->getData());
            if ($this->Admins->save($admin)) {
                $this->Flash->success(__('The admin has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The admin could not be saved. Please, try again.'));
        }
        $accounts = $this->Admins->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('admin', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Admin id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $admin = $this->Admins->get($id);
        if ($this->Admins->delete($admin)) {
            $this->Flash->success(__('The admin has been deleted.'));
        } else {
            $this->Flash->error(__('The admin could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Dashboard (admin landing page)
     */
    public function dashboard()
    {
        $Participants    = $this->fetchTable('Participants');
        $SupportWorkers  = $this->fetchTable('SupportWorkers');

        $participantsActive = $Participants->find()
            ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
            ->count();

        $supportWorkersActive = $SupportWorkers->find()
            ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
            ->count();

        $admin = null;
        $identity = $this->request->getAttribute('identity');
        if ($identity) {
            $admin = $this->Admins->find()
                ->contain(['Accounts'])
                ->where(['account_id' => $identity->get('id')])
                ->first();
        }

        $this->set(compact('admin', 'participantsActive', 'supportWorkersActive'));
    }

    /**
     * Kpis function
    **/
    public function kpis()
    {
        $this->request->allowMethod(['get']);

        $Participants    = $this->fetchTable('Participants');
        $SupportWorkers  = $this->fetchTable('SupportWorkers');

        $data = [
            'participants'   => $Participants->find()
                ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
                ->count(),
            'supportWorkers' => $SupportWorkers->find()
                ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
                ->count(),
        ];

        return $this->response->withType('application/json')
            ->withStringBody(json_encode($data));
    }

}
