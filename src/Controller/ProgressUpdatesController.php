<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * ProgressUpdates Controller
 *
 * @property \App\Model\Table\ProgressUpdatesTable $ProgressUpdates
 */
class ProgressUpdatesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $order = $this->request->getQuery('order', 'latest');
        $dir   = ($order === 'oldest') ? 'ASC' : 'DESC';

        // Only admin/support worker may access index
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));
        $allowed = ['admin', 'supportworker'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('You are not allowed to access Progress Updates.'));
            return $this->redirect('/');
        }

        $query = $this->ProgressUpdates
            ->find()
            ->contain(['Participants', 'Goals', 'Milestones', 'Accounts'])
            ->orderBy(['ProgressUpdates.created' => $dir]);

        // Apply table policy scope
        $query = $this->Authorization->applyScope($query, 'index');

        $progressUpdates = $this->paginate($query);

        $this->set(compact('progressUpdates', 'order'));
    }


    /**
     * View method
     *
     * @param string|null $id Progress Update id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $progressUpdate = $this->ProgressUpdates->get($id, contain: ['Milestones', 'Participants', 'Goals', 'Accounts']);

        // Entity authorization (view) — admin or assigned support worker only
        $this->Authorization->authorize($progressUpdate, 'view');

        $this->set(compact('progressUpdate'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $progressUpdate = $this->ProgressUpdates->newEmptyEntity();
        if ($this->request->is('post')) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());

            // Entity authorization (add) — admin or assigned support worker only
            $this->Authorization->authorize($progressUpdate, 'add');

            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The progress update has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The progress update could not be saved. Please, try again.'));
        }
        $milestones = $this->ProgressUpdates->Milestones->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $participants = $this->ProgressUpdates->Participants->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $goals = $this->ProgressUpdates->Goals->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $accounts = $this->ProgressUpdates->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('progressUpdate', 'milestones', 'participants', 'goals', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Progress Update id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $progressUpdate = $this->ProgressUpdates->get($id, contain: []);

        // Entity authorization (edit) — admin or assigned support worker only
        $this->Authorization->authorize($progressUpdate, 'edit');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());
            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The progress update has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The progress update could not be saved. Please, try again.'));
        }
        $milestones = $this->ProgressUpdates->Milestones->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $participants = $this->ProgressUpdates->Participants->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $goals = $this->ProgressUpdates->Goals->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $accounts = $this->ProgressUpdates->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('progressUpdate', 'milestones', 'participants', 'goals', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Progress Update id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $progressUpdate = $this->ProgressUpdates->get($id);

        // Entity authorization (delete) — admin or assigned support worker only
        $this->Authorization->authorize($progressUpdate, 'delete');

        if ($this->ProgressUpdates->delete($progressUpdate)) {
            $this->Flash->success(__('The progress update has been deleted.'));
        } else {
            $this->Flash->error(__('The progress update could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
