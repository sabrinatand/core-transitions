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

        $P     = $this->Participants;
        $Goals = $P->NdisGoals;

        $query = $P->find()
            ->enableAutoFields(true) // keep ALL participant columns incl. account_id
            ->contain([
                'Accounts' => function ($q) {
                    return $q->select(['Accounts.id', 'Accounts.email']);
                }
            ])
            ->select([
                'goals_count' => $Goals->find()->func()->count('DISTINCT NdisGoals.id'),
            ])
            ->leftJoinWith('NdisGoals')
            ->groupBy([$P->aliasField('id')]); // group by participant

        // Apply authorization scope (admin: all; participant: self; supportworker: assigned; guardian: linked)
        $query = $this->Authorization->applyScope($query, 'index');

//        if ($role === 'supportworker') {
//            $sw = $this->fetchTable('SupportWorkers')
//                ->find()->select(['id'])
//                ->where(['account_id' => $identity->get('id')])
//                ->first();
//
//            if ($sw) {
//                $query = $query
//                    ->matching('ParticipantSupportWorkers', function ($q) use ($sw) {
//                        return $q->where(['ParticipantSupportWorkers.support_worker_id' => $sw->id]);
//                    })
//                    ->distinct([$P->aliasField('id')]);
//            } else {
//                $query = $query->where(['1 = 0']);
//            }
//        }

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
        $participant = $this->Participants->find()
            ->where(['Participants.id' => $id])
            ->contain([
                'Accounts',
                'Activities',
                'Messages',
                'NdisGoals' => function ($q) {
                    return $q->where(['NdisGoals.is_archived' => false]);
                },
                'ParticipantRewards',
                'ParticipantSupportWorkers',
                'ProgressUpdates'
            ])
            ->firstOrFail();

        // Entity authorization: view
        $this->Authorization->authorize($participant, 'view');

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

        // Entity authorization: add
        $this->Authorization->authorize($participant, 'add');

        if ($this->request->is('post')) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find(type:'list', limit: 200)->all();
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

        // Entity authorization: edit
        $this->Authorization->authorize($participant, 'edit');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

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

        // Entity authorization: delete
        $this->Authorization->authorize($participant, 'delete');

        if ($this->Participants->delete($participant)) {
            $this->Flash->success(__('The participant has been deleted.'));
        } else {
            $this->Flash->error(__('The participant could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
