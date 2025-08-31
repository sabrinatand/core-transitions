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
        $supportWorker = $this->SupportWorkers->get((int)$id, [
            'contain' => [
                'Accounts' => fn($q) => $q->select(['id','email']),
                'Participants' => function ($q) {
                    // If you want only active links, uncomment the next line and keep the join:
                    // return $q->innerJoinWith('ParticipantSupportWorkers', fn($jq) => $jq->find('active'))
                    return $q
                        ->select([
                            'Participants.id','Participants.first_name','Participants.last_name',
                            // include junction fields in the select if you select explicitly
                            'ParticipantSupportWorkers.start_date',
                            'ParticipantSupportWorkers.end_date',
                        ])
                        ->innerJoinWith('ParticipantSupportWorkers')
                        ->orderAsc('Participants.first_name');
                },
            ],
        ]);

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
        $accounts = $this->SupportWorkers->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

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
        $accounts = $this->SupportWorkers->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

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

    // src/Controller/SupportWorkersController.php
    public function dashboard()
    {
        $identity = $this->request->getAttribute('identity');

        // find the support worker record linked to this account
        $sw = $this->SupportWorkers->find()
            ->select(['id', 'first_name', 'last_name'])
            ->where(['account_id' => $identity->get('id')])
            ->first();

        if (!$sw) {
            // no SW profile -> show empty page (or redirect)
            $this->set([
                'supportWorker'       => null,
                'assignedParticipants'=> [],
                'todaysShifts'        => 0,
                'pendingApprovals'    => 0,
            ]);
            return;
        }

        $assignedParticipants = $this->SupportWorkers->Participants->find()
            ->matching('ParticipantSupportWorkers', function ($q) use ($sw) {
                return $q->where(['ParticipantSupportWorkers.support_worker_id' => $sw->id]);
            })
            ->contain([
                'Accounts' => fn($q) => $q->select(['Accounts.id','Accounts.email']),
                'NdisGoals' => function ($q) {
                    return $q->select(['NdisGoals.id','NdisGoals.participant_id','NdisGoals.title','NdisGoals.status'])
                        ->where(['NdisGoals.status IN' => ['planned','in_progress','on_hold']])
                        ->contain([
                            'Milestones' => fn($m) => $m->select(['Milestones.id','Milestones.goal_id','Milestones.status'])
                        ]);
                },
            ])
            ->distinct(['Participants.id'])
            ->orderByAsc('Participants.first_name')
            ->all();

        $todaysShifts     = 0;
        $pendingApprovals = 0;

        $this->set(compact('sw', 'assignedParticipants', 'todaysShifts', 'pendingApprovals'));
        $this->set('supportWorker', $sw);
    }

}
