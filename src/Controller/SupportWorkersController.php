<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\Exception\RecordNotFoundException;

/**
 * SupportWorkers Controller
 *
 * @property \App\Model\Table\SupportWorkersTable $SupportWorkers
 */
class SupportWorkersController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->SupportWorkers->find()
            ->contain(['Accounts']);
        $supportWorkers = $this->paginate($query);

        $this->set(compact('supportWorkers'));
    }

    /**
     * View method
     *
     * @param string|null $id Support Worker id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $supportWorker = $this->SupportWorkers->get($id, contain: ['Accounts', 'Activities', 'ParticipantSupportWorkers']);
        $this->set(compact('supportWorker'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $supportWorker = $this->SupportWorkers->newEmptyEntity();
        if ($this->request->is('post')) {
            $supportWorker = $this->SupportWorkers->patchEntity($supportWorker, $this->request->getData());
            if ($this->SupportWorkers->save($supportWorker)) {
                $this->Flash->success(__('The support worker has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The support worker could not be saved. Please, try again.'));
        }
        $accounts = $this->SupportWorkers->Accounts->find('list', limit: 200)->all();
        $this->set(compact('supportWorker', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Support Worker id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $supportWorker = $this->SupportWorkers->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $supportWorker = $this->SupportWorkers->patchEntity($supportWorker, $this->request->getData());
            if ($this->SupportWorkers->save($supportWorker)) {
                $this->Flash->success(__('The support worker has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The support worker could not be saved. Please, try again.'));
        }
        $accounts = $this->SupportWorkers->Accounts->find('list', limit: 200)->all();
        $this->set(compact('supportWorker', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Support Worker id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $supportWorker = $this->SupportWorkers->get($id);
        if ($this->SupportWorkers->delete($supportWorker)) {
            $this->Flash->success(__('The support worker has been deleted.'));
        } else {
            $this->Flash->error(__('The support worker could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function dashboard()
    {
        $identity = $this->request->getAttribute('identity');
        $accountId = $identity?->get('id');

        if (!$accountId) {
            $this->Flash->error(__('You must be logged in.'));

            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }

        $supportWorker = $this->SupportWorkers->find()
            ->where(['SupportWorkers.account_id' => $accountId])
            ->first();

        if (!$supportWorker) {
            throw new RecordNotFoundException('Support Worker profile not found for this account.');
        }

        $greetName = trim($supportWorker->first_name . ' ' . $supportWorker->last_name);
        if ($greetName === '') {
            $greetName = 'Support Worker';
        }
        $this->set(compact('greetName', 'supportWorker'));

        $ParticipantSupportWorkers = $this->fetchTable('ParticipantSupportWorkers');
        $ParticipantsTable = $this->fetchTable('Participants');
        $NdisGoalsTable = $this->fetchTable('NdisGoals');
        $MilestonesTable = $this->fetchTable('Milestones');

        $assignedParticipants = $ParticipantSupportWorkers->find()
            ->where(['support_worker_id' => $supportWorker->id])
            ->contain([
                'Participants.NdisGoals' => function ($q) {
                    return $q->order(['NdisGoals.created' => 'DESC']);
                },
            ])
            ->all()
            ->extract('participant')
            ->toArray();

        $todaysShifts = null;
        $pendingApprovals = null;

        $this->set(compact(
            'supportWorker',
            'assignedParticipants',
            'greetName',
            'todaysShifts',
            'pendingApprovals',
        ));
    }
}
