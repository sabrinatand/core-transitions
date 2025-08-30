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


    public function supportWorkerOptions($participantId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);
        $participantId = (int)$participantId;
        if ($participantId <= 0) {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode([]));
        }

        // allow keeping the currently-selected SW on edit
        $includeId = (int)($this->request->getQuery('include_id') ?? 0);

        // all support workers as an id=>label array
        $all = $this->ParticipantSupportWorkers->SupportWorkers
            ->find('list')
            ->toArray();

        // ids already linked to this participant
        $rows = $this->ParticipantSupportWorkers->find()
            ->select(['support_worker_id'])
            ->where(['participant_id' => $participantId])
            ->all();

        $linkedIds = array_map(fn($r) => (int)$r->support_worker_id, $rows->toArray());

        // remove linked ones (but keep the current selection when editing)
        foreach ($linkedIds as $id) {
            if ($includeId > 0 && $id === $includeId) {
                continue;
            }
            // keys in $all may be strings, so unset both types defensively
            unset($all[$id], $all[(string)$id]);
        }

        return $this->response->withType('application/json')
            ->withStringBody(json_encode($all));
    }

    public function participantOptions($supportWorkerId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);
        $supportWorkerId = (int)$supportWorkerId;
        if ($supportWorkerId <= 0) {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode([]));
        }

        // allow keeping the currently-selected participant on edit
        $includeId = (int)($this->request->getQuery('include_id') ?? 0);

        // all participants as an id=>label array
        $all = $this->ParticipantSupportWorkers->Participants
            ->find('list')
            ->toArray();

        // ids already linked to this support worker
        $rows = $this->ParticipantSupportWorkers->find()
            ->select(['participant_id'])
            ->where(['support_worker_id' => $supportWorkerId])
            ->all();

        $linkedIds = array_map(fn($r) => (int)$r->participant_id, $rows->toArray());

        // remove linked ones (but keep the current selection when editing)
        foreach ($linkedIds as $id) {
            if ($includeId > 0 && $id === $includeId) {
                continue;
            }
            unset($all[$id], $all[(string)$id]);
        }

        return $this->response->withType('application/json')
            ->withStringBody(json_encode($all));
    }


}
