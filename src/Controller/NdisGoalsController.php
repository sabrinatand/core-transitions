<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * NdisGoals Controller
 *
 * @property \App\Model\Table\NdisGoalsTable $NdisGoals
 */
class NdisGoalsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->NdisGoals->find()
            ->contain(['Participants']);
        $ndisGoals = $this->paginate($query);

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $canDeleteFor = [];

        if ($role === 'admin') {
            $canDeleteFor = ['*' => true];
        } else {
            $assignedIds = $this->assignedParticipantIds();
            if ($assignedIds) {
                $canDeleteFor = array_fill_keys($assignedIds, true);
            }
        }

        $this->set(compact('ndisGoals', 'canDeleteFor', 'role'));
    }


    /**
     * View method
     *
     * @param string|null $id Ndis Goal id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $ndisGoal = $this->NdisGoals->get($id, contain: ['Participants']);
        $this->set(compact('ndisGoal'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $ndisGoal = $this->NdisGoals->newEmptyEntity();
        if ($this->request->is('post')) {
            $ndisGoal = $this->NdisGoals->patchEntity($ndisGoal, $this->request->getData());
            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The ndis goal has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The ndis goal could not be saved. Please, try again.'));
        }
        $participants = $this->NdisGoals->Participants->find('list', limit: 200)->all();
        $this->set(compact('ndisGoal', 'participants'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Ndis Goal id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $ndisGoal = $this->NdisGoals->get($id, contain: []);

        $backUrl = $this->request->getQuery('redirect')
            ?: $this->request->referer(true)
                ?: ['action' => 'index'];

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();


            $identity = $this->request->getAttribute('identity');
            $role = strtolower((string)($identity?->get('role') ?? ''));


            if ($role === 'supportworker') {
                unset($data['participant_id']);
                $ndisGoal->setAccess('participant_id', false);
            }

            $ndisGoal = $this->NdisGoals->patchEntity($ndisGoal, $data);
            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('Goal updated successfully.'));
                return $this->redirect($backUrl);
            }
            $this->Flash->error(__('The ndis goal could not be updated. Please, try again.'));
        }

        $participants = $this->NdisGoals->Participants->find('list', limit: 200)->all();
        $this->set(compact('ndisGoal', 'participants', 'backUrl'));
    }


    /**
     * Delete method
     *
     * @param string|null $id Ndis Goal id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);

        $ndisGoal = $this->NdisGoals->get($id, [
            'fields' => ['id', 'participant_id']
        ]);

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        if ($role !== 'admin') {
            if ($role !== 'supportworker') {
                $this->Flash->error(__('You are not allowed to delete this goal.'));
                return $this->redirect($this->referer(['action' => 'index'], true));
            }

            $swId = $this->fetchTable('SupportWorkers')
                ->find()
                ->select(['id'])
                ->where(['account_id' => $identity->get('id')])
                ->first()?->id;

            if (!$swId) {
                $this->Flash->error(__('You are not allowed to delete this goal.'));
                return $this->redirect($this->referer(['action' => 'index'], true));
            }

            $today = \Cake\I18n\FrozenDate::today();
            $assigned = $this->fetchTable('ParticipantSupportWorkers')->exists([
                'participant_id'    => $ndisGoal->participant_id,
                'support_worker_id' => $swId,
                'start_date <='     => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ]);

            if (!$assigned) {
                $this->Flash->error(__('You are not allowed to delete this goal.'));
                return $this->redirect($this->referer(['action' => 'index'], true));
            }
        }

        if ($this->NdisGoals->delete($ndisGoal)) {
            $this->Flash->success(__('The ndis goal has been deleted.'));
        } else {
            $this->Flash->error(__('The ndis goal could not be deleted. Please, try again.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

}
