<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * ParticipantSupportWorkers Controller
 *
 * @property \App\Model\Table\ParticipantSupportWorkersTable $ParticipantSupportWorkers
 */
class ParticipantSupportWorkersController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->ParticipantSupportWorkers->find()
            ->contain(['Participants', 'SupportWorkers']);
        $participantSupportWorkers = $this->paginate($query);

        $this->set(compact('participantSupportWorkers'));
    }

    /**
     * View method
     *
     * @param string|null $id Participant Support Worker id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id, contain: ['Participants', 'SupportWorkers']);
        $this->set(compact('participantSupportWorker'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->newEmptyEntity();
        if ($this->request->is('post')) {
            $participantSupportWorker = $this->ParticipantSupportWorkers->patchEntity($participantSupportWorker, $this->request->getData());
            if ($this->ParticipantSupportWorkers->save($participantSupportWorker)) {
                $this->Flash->success(__('The participant support worker has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant support worker could not be saved. Please, try again.'));
        }
        $participants = $this->ParticipantSupportWorkers->Participants->find(type:'list', limit: 200)->all();
        $supportWorkers = $this->ParticipantSupportWorkers->SupportWorkers->find(type:'list', limit: 200)->all();
        $this->set(compact('participantSupportWorker', 'participants', 'supportWorkers'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Participant Support Worker id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $participantSupportWorker = $this->ParticipantSupportWorkers->patchEntity($participantSupportWorker, $this->request->getData());
            if ($this->ParticipantSupportWorkers->save($participantSupportWorker)) {
                $this->Flash->success(__('The participant support worker has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant support worker could not be saved. Please, try again.'));
        }
        $participants = $this->ParticipantSupportWorkers->Participants->find(type: 'list', limit: 200)->all();
        $supportWorkers = $this->ParticipantSupportWorkers->SupportWorkers->find(type: 'list', limit: 200)->all();
        $this->set(compact('participantSupportWorker', 'participants', 'supportWorkers'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Participant Support Worker id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id);
        if ($this->ParticipantSupportWorkers->delete($participantSupportWorker)) {
            $this->Flash->success(__('The participant support worker has been deleted.'));
        } else {
            $this->Flash->error(__('The participant support worker could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function dashboard()
    {
        $userAccountId = $this->request->getAttribute('identity')?->get('id');

        if (!$userAccountId) {
            $this->Flash->error(__('Cannot determine logged-in support worker.'));
            return $this->redirect('/');
        }

        $supportWorker = $this->SupportWorkers->find()
            ->contain([
                'ParticipantSupportWorkers' => [
                    'Participants' => [
                        'NdisGoals' => function ($q) {
                            return $q->where([
                                'NdisGoals.status IN' => ['planned', 'in_progress', 'on_hold']
                            ]);
                        }
                    ]
                ]
            ])
            ->where(['SupportWorkers.account_id' => $userAccountId])
            ->firstOrFail();

        $assignedParticipants = [];
        foreach ($supportWorker->participant_support_workers as $psw) {
            $assignedParticipants[] = $psw->participant;
        }

        $todaysShifts = null;
        $pendingApprovals = null;

        $this->set(compact('supportWorker', 'assignedParticipants', 'todaysShifts', 'pendingApprovals'));
    }

}
