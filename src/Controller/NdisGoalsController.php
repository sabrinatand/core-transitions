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

    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('FormProtection');
    }
    public function beforeFilter(\Cake\Event\EventInterface $event): void
    {
        parent::beforeFilter($event);
        if ($this->request->getParam('action') === 'index') {
            $this->Authorization->skipAuthorization();
        }
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        if (in_array($this->request->getParam('action'), ['add','edit','delete'], true)
            && $role === 'participant') {
            $this->Flash->error(__('Participants are not allowed to modify goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }
    }
    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $query = $this->NdisGoals->find()->contain(['Participants']);

        if ($role === 'participant') {

            $participantId = $identity?->get('participant_id');


            if (empty($participantId)) {
                $accountId = $identity?->get('id');
                $participantId = $this->fetchTable('Participants')->find()
                    ->select(['id'])
                    ->where(['account_id' => $accountId])
                    ->first()?->id;
            }

            if (empty($participantId)) {
                $query = $query->where(['1 = 0']);
            } else {
                $query = $query->where(['NdisGoals.participant_id' => $participantId]);
            }
        }

        $ndisGoals = $this->paginate($query);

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

        $backUrl = $this->request->getQuery('redirect');

        if (!$backUrl) {
            $ref = $this->request->referer(true);
            $here = $this->request->getRequestTarget();

            if ($ref && (!is_string($ref) || !str_contains((string)$ref, (string)$here))) {
                $backUrl = $ref;
            }
        }

        if (!$backUrl) {
            if (!empty($ndisGoal->participant_id)) {
                $backUrl = ['controller' => 'Participants', 'action' => 'view', $ndisGoal->participant_id];
            } else {
                $backUrl = ['action' => 'index'];
            }
        }

        $this->set(compact('ndisGoal', 'backUrl'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add(?int $participant_id = null)
    {
        $Participants = $this->fetchTable('Participants');

        $lockedParticipant = null;
        if ($participant_id !== null) {
            $lockedParticipant = $Participants->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['id' => $participant_id])
                ->first();
            if (!$lockedParticipant) {
                $this->Flash->error(__('Participant not found.'));
                return $this->redirect(['controller' => 'Participants', 'action' => 'index']);
            }
        }

        $ndisGoal = $this->NdisGoals->newEmptyEntity();
        if ($lockedParticipant) {
            $ndisGoal->participant_id = $lockedParticipant->id;
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($lockedParticipant) {
                $data['participant_id'] = $lockedParticipant->id;
            }

            // Whitelist the expected fields (avoid mass-assignment)
            $allowed = ['participant_id','title','description','status','target_date','difficulty'];

            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $data,
                ['fields' => $allowed, 'validate' => 'default']
            );

            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The goal has been saved.'));
                if ($lockedParticipant) {
                    return $this->redirect(['controller' => 'Participants', 'action' => 'view', $lockedParticipant->id]);
                }
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The goal could not be saved. Please, fix the errors and try again.'));
        }

        $participants = $this->NdisGoals->Participants->find('list', limit: 200)->all();

        $backUrl = $lockedParticipant
            ? ['controller' => 'Participants', 'action' => 'view', $lockedParticipant->id]
            : ['action' => 'index'];

        $this->set(compact('ndisGoal', 'participants', 'lockedParticipant', 'backUrl'));
        $this->render('add');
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
        //check active milestones
        $hasUnfinished = $this->NdisGoals->Milestones->exists([
            'goal_id'      => $ndisGoal->id,
            'is_completed' => 0,
        ]);

        if ($hasUnfinished) {
            $this->Flash->error(__('This goal has unfinished milestones and cannot be deleted.'));
            return $this->redirect($this->referer(['action' => 'index'], true));
        }

        if ($this->NdisGoals->delete($ndisGoal)) {
            $this->Flash->success(__('The ndis goal has been deleted.'));
        } else {
            $this->Flash->error(__('The ndis goal could not be deleted. Please, try again.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }
}
