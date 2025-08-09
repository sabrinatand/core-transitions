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
        $query = $this->ProgressUpdates->find()
            ->contain(['Milestones', 'Participants', 'Goals', 'Accounts']);
        $progressUpdates = $this->paginate($query);

        $this->set(compact('progressUpdates'));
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
            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The progress update has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The progress update could not be saved. Please, try again.'));
        }
        $milestones = $this->ProgressUpdates->Milestones->find('list', limit: 200)->all();
        $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
        $goals = $this->ProgressUpdates->Goals->find('list', limit: 200)->all();
        $accounts = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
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
        if ($this->request->is(['patch', 'post', 'put'])) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());
            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The progress update has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The progress update could not be saved. Please, try again.'));
        }
        $milestones = $this->ProgressUpdates->Milestones->find('list', limit: 200)->all();
        $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
        $goals = $this->ProgressUpdates->Goals->find('list', limit: 200)->all();
        $accounts = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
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
        if ($this->ProgressUpdates->delete($progressUpdate)) {
            $this->Flash->success(__('The progress update has been deleted.'));
        } else {
            $this->Flash->error(__('The progress update could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
