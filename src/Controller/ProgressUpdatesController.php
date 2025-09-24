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
        $dir = ($order === 'oldest') ? 'ASC' : 'DESC';


        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));
        $allowed = ['admin', 'supportworker'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('You are not allowed to access shift note.'));
            return $this->redirect('/');
        }


        $query = $this->ProgressUpdates
            ->find()
            ->contain([
                'Participants',
                'Accounts',
                'Activities' => ['NdisGoals'],
            ])
            ->orderBy(['ProgressUpdates.created' => $dir]);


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
        $progressUpdate = $this->ProgressUpdates->get($id, [
            'contain' => [
                'Participants',
                'Accounts',
                'Activities' => ['NdisGoals'],
            ]
        ]);
        $this->Authorization->authorize($progressUpdate, 'view');
        $redirect = $this->request->getQuery('redirect');
        if (!$redirect) {
            $redirect = ['controller' => 'Activities', 'action' => 'view', $progressUpdate->activity_id];
        }
        $this->set(compact('progressUpdate', 'redirect'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $progressUpdate = $this->ProgressUpdates->newEmptyEntity();

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $activityId = (int)$this->request->getQuery('activity_id');
        $activity = null;
        $locked = false;

        if ($activityId) {
            $activity = $this->ProgressUpdates->Activities->get($activityId, [
                'contain' => ['Participants', 'SupportWorkers']
            ]);

            if (!empty($activity->progress_updates)) {
                $this->Flash->error(__('This activity already has a shift note. You cannot add another one.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $activity->id]);
            }

            if ($activity->status !== 'done') {
                $this->Flash->error(__('You can only add a shift note after the activity is done.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $activity->id]);
            }

            $progressUpdate->activity_id    = $activity->id;
            $progressUpdate->participant_id = $activity->participant_id;
            $progressUpdate->account_id     = $activity->account_id;
            $locked = true;
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($role === 'supportworker') {
                $data['account_id'] = $identity->get('id');
            }

            if ($activity) {
                $data['activity_id']    = $activity->id;
                $data['participant_id'] = $activity->participant_id;
                $data['account_id']     = $activity->account_id;
                $data['start_time']     = $activity->start_time;
                $data['finish_time']    = $activity->finish_time;
            }

            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $data);
            $this->Authorization->authorize($progressUpdate, 'add');

            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The shift note has been saved.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $progressUpdate->activity_id]);
            }
            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        if (!$locked) {
            if ($role === 'supportworker') {
                $participants = $this->ProgressUpdates->Participants
                    ->find('list')
                    ->matching('ParticipantSupportWorkers', function ($q) use ($identity) {
                        return $q->where(['ParticipantSupportWorkers.account_id' => $identity->get('id')]);
                    })
                    ->all();

                $accounts = $this->ProgressUpdates->Accounts
                    ->find('list')
                    ->where(['Accounts.id' => $identity->get('id')])
                    ->all();
            } else {
                $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
                $accounts = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
            }

            $activities = $this->ProgressUpdates->Activities->find('list', limit: 200)->all();
        } else {
            $participants = $accounts = $activities = [];
        }

        $this->set(compact('progressUpdate', 'participants', 'accounts', 'activities', 'activity', 'locked'));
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
        $this->Authorization->authorize($progressUpdate, 'edit');


        if ($this->request->is(['patch', 'post', 'put'])) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());
            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The shift note has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }


        $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
        $accounts = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
        $activities = $this->ProgressUpdates->Activities->find('list', limit: 200)->all();


        $participants = $participants ?? [];
        $accounts = $accounts ?? [];
        $activities = $activities ?? [];


        $this->set(compact('progressUpdate', 'participants', 'accounts', 'activities'));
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
        $this->Authorization->authorize($progressUpdate, 'delete');


        if ($this->ProgressUpdates->delete($progressUpdate)) {
            $this->Flash->success(__('The shift note has been deleted.'));
        } else {
            $this->Flash->error(__('The shift note could not be deleted. Please, try again.'));
        }
        return $this->redirect(['action' => 'index']);
    }
}
