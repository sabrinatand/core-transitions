<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Participants Controller
 *
 * @property \App\Model\Table\ParticipantsTable $Participants
 */
class ParticipantsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        // Base query
        $query = $this->Participants->find()
            ->contain(['Accounts']);

        if ($role === 'supportworker') {
            // Map the logged-in account -> support worker id
            $sw = $this->fetchTable('SupportWorkers')
                ->find()
                ->select(['id'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            if ($sw) {
                // Only participants assigned to this support worker
                $query = $query
                    ->matching('ParticipantSupportWorkers', function ($q) use ($sw) {
                        return $q->where([
                            'ParticipantSupportWorkers.support_worker_id' => $sw->id,
                        ]);
                    })
                    ->distinct(['Participants.id']);
            } else {
                // No SW profile linked to this account – return empty list
                $query = $query->where(['1 = 0']);
            }
        }
        // (Admins – and any other roles – see the full list)

        $participants = $this->paginate($query);
        $this->set(compact('participants'));
    }

    /**
     * View method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $participant = $this->Participants->get($id, contain: ['Accounts', 'Activities', 'Messages', 'NdisGoals', 'ParticipantRewards', 'ParticipantSupportWorkers', 'ProgressUpdates']);
        $this->set(compact('participant'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $participant = $this->Participants->newEmptyEntity();
        if ($this->request->is('post')) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find('list', limit: 200)->all();
        $this->set(compact('participant', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $participant = $this->Participants->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find('list', limit: 200)->all();
        $this->set(compact('participant', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $participant = $this->Participants->get($id);
        if ($this->Participants->delete($participant)) {
            $this->Flash->success(__('The participant has been deleted.'));
        } else {
            $this->Flash->error(__('The participant could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
