<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\FrozenTime;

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
            options: ['limit' => 200],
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
            options: ['limit' => 200],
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
    // src/Controller/SupportWorkersController.php

    public function dashboard()
    {
        $identity = $this->request->getAttribute('identity');

        if (!$identity) {
            // if you have a login route, you can redirect there
            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }

        // The logged-in support worker's Account row
        $supportWorker = $this->fetchTable('Accounts')->find()
            ->select(['id','first_name','last_name','email'])
            ->where([
                'Accounts.id'   => $identity->get('id'),
                'Accounts.role' => 'supportworker',
            ])
            ->first();

        if (!$supportWorker) {
            $this->set([
                'supportWorker'        => null,
                'assignedParticipants' => [],
                'todaysShifts'         => 0,
                'pendingApprovals'     => 0,
                'upcomingActivities'   => [],
                'newsEvents'           => [],
            ]);

            return;
        }

        // ---- Assigned participants (your existing query) ----
        $assignedParticipants = $this->fetchTable('Accounts')->find()
            ->select(['Accounts.id','Accounts.first_name','Accounts.last_name','Accounts.email'])
            ->matching('ParticipantSupportWorkers', function ($q) use ($supportWorker) {
                return $q->where(['ParticipantSupportWorkers.account_id' => $supportWorker->id]);
            })
            ->where(['Accounts.role' => 'participant'])
            ->orderAsc('Accounts.first_name')
            ->orderAsc('Accounts.last_name')
            ->all();

        $todaysShifts     = 0;
        $pendingApprovals = 0;

        // ---- Upcoming activities (OLD → NEW by start_time) ----
        $today = FrozenTime::today();

        // ---- Upcoming activities (OLD → NEW by start_time) ----
        $today          = FrozenTime::today();
        $activitiesTable = $this->fetchTable('Activities');

        $upcomingActivities = $activitiesTable->find()
            ->matching('Participants.ParticipantSupportWorkers', function ($q) use ($supportWorker) {
                return $q->where([
                    'ParticipantSupportWorkers.account_id' => $supportWorker->id,
                ]);
            })
            ->where([
                'Activities.start_time >=' => $today,
            ])
            ->orderAsc('Activities.start_time')
            ->distinct(['Activities.id'])
            ->limit(5)
            ->all();
        // ---- Optional: News & Events for the dashboard ----
        $newsEvents = $this->fetchTable('NewsEvents')->find()
            ->orderDesc('created')
            ->limit(6)
            ->all();

        $this->set(compact(
            'supportWorker',
            'assignedParticipants',
            'todaysShifts',
            'pendingApprovals',
            'upcomingActivities',
            'newsEvents',
        ));
    }
}
