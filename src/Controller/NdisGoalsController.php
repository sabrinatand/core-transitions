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
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('FormProtection');
    }

    public function beforeFilter(\Cake\Event\EventInterface $event): void
    {
        parent::beforeFilter($event);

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

    /**
     * Index method
     */
    public function index(?int $participantId = null)
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $query = $this->NdisGoals->find('active')
            ->select([
                'NdisGoals.id','NdisGoals.participant_id','NdisGoals.title',
                'NdisGoals.description','NdisGoals.status','NdisGoals.target_date'
            ])
            ->contain([
                'Participants' => fn($q) => $q->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ]);

        // optional filter by participant
        $requestedPid = $participantId ?? (is_numeric($this->request->getQuery('participant_id') ?? null)
            ? (int)$this->request->getQuery('participant_id') : null);

        if ($requestedPid !== null) {
            $participant = $this->NdisGoals->Participants->get($requestedPid, fields: ['id']);
            $this->Authorization->authorize($participant, 'view');
            $query->where(['NdisGoals.participant_id' => $requestedPid]);
        }

        // apply table policy (role-based scope)
        $query = $this->Authorization->applyScope($query, 'index');

        $ndisGoals = $this->paginate($query);

        // build participants dropdown (for add button)
        $participants = [];
        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;

            $listQuery = $Participants->find('list', [
                'keyField'   => 'id',
                'valueField' => function ($row) {
                    $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                    return $name !== '' ? $name : ('#' . $row->id);
                },
            ])->orderByAsc('first_name')->orderByAsc('last_name');

            if ($role === 'supportworker') {
                // Table Policy already restricts visible participants
                // 这里只展示 scope 里的 participants
                $visibleIds = $query->all()->extract('participant_id')->toList();
                if (!empty($visibleIds)) {
                    $listQuery->where(['Participants.id IN' => $visibleIds]);
                } else {
                    $listQuery->where(['1 = 0']);
                }
            }

            $participants = $listQuery->all();
        }

        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $this->set(compact('ndisGoals', 'role', 'participants'));
    }

    /**
     * View method
     */
    public function view($id = null)
    {
        $ndisGoal = $this->NdisGoals->find()
            ->where(['NdisGoals.id' => $id])
            ->contain(['Participants'])
            ->firstOrFail();

        $this->Authorization->authorize($ndisGoal, 'view');

        $backUrl = $this->referer(['action' => 'index'], true);

        $this->set(compact('ndisGoal', 'backUrl'));
    }

    /**
     * Add method
     */
    public function add(?int $participant_id = null)
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));
        $Participants = $this->NdisGoals->Participants;

        // build participant dropdown
        $listQuery = $Participants->find('list')
            ->orderByAsc('first_name')->orderByAsc('last_name');

        if ($role === 'supportworker') {
            $allowedIds = $this->Authorization->applyScope(
                $Participants->find()->select(['id']), 'index'
            )->all()->extract('id')->toList();

            if (!empty($allowedIds)) {
                $listQuery->where(['Participants.id IN' => $allowedIds]);
            } else {
                $listQuery->where(['1 = 0']);
            }
        }

        $participants = $listQuery->all();

        $ndisGoal = $this->NdisGoals->newEmptyEntity();
        if ($participant_id !== null) {
            $ndisGoal->participant_id = $participant_id;
        }

        if ($this->request->is('post')) {
            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $this->request->getData(),
                ['fields' => ['participant_id','title','description','status','target_date','difficulty']]
            );

            $this->Authorization->authorize($ndisGoal, 'add');

            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The goal has been saved.'));
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__('The goal could not be saved. Please, try again.'));
        }

        $backUrl = ['action' => 'index'];
        $this->set(compact('ndisGoal', 'participants', 'backUrl'));
    }

    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $ndisGoal = $this->NdisGoals->get($id, contain: ['Participants']);
        $this->Authorization->authorize($ndisGoal, 'edit');

        if ($this->request->is(['patch','post','put'])) {
            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $this->request->getData(),
                ['fields' => ['title','description','status','target_date','difficulty']]
            );

            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The goal has been updated.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The goal could not be updated. Please, try again.'));
        }

        $backUrl = $this->referer(['action' => 'index'], true);

        $this->set(compact('ndisGoal', 'backUrl'));
    }

    /**
     * Delete method
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post','delete']);
        $ndisGoal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($ndisGoal, 'delete');

        if ($this->NdisGoals->delete($ndisGoal)) {
            $this->Flash->success(__('The goal has been deleted.'));
        } else {
            $this->Flash->error(__('The goal could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Archived list
     */
    public function archived(?int $participantId = null)
    {
        $query = $this->NdisGoals->find('archived')
            ->select([
                'NdisGoals.id','NdisGoals.participant_id','NdisGoals.title',
                'NdisGoals.description','NdisGoals.status','NdisGoals.target_date',
                'NdisGoals.is_archived'
            ])
            ->contain([
                'Participants' => fn($q) => $q->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ]);

        if ($participantId !== null) {
            $participant = $this->NdisGoals->Participants->get($participantId, fields: ['id']);
            $this->Authorization->authorize($participant, 'view');
            $query->where(['NdisGoals.participant_id' => $participantId]);
        }

        $query = $this->Authorization->applyScope($query, 'archived');
        $ndisGoals = $this->paginate($query);

        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $role = strtolower((string)$this->request->getAttribute('identity')->get('role'));
        $this->set(compact('ndisGoals', 'role'));
        $this->render('archived');
    }

    public function archive($id = null)
    {
        $this->request->allowMethod(['post','patch','put']);
        $goal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($goal, 'archive');

        $goal->is_archived = 1;
        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('Goal archived.'));
        } else {
            $this->Flash->error(__('Failed to archive the goal.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    public function unarchive($id = null)
    {
        $this->request->allowMethod(['post','patch','put']);
        $goal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($goal, 'unarchive');

        $goal->is_archived = 0;
        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('Goal unarchived.'));
        } else {
            $this->Flash->error(__('Failed to unarchive the goal.'));
        }

        return $this->redirect($this->referer(['action' => 'archived'], true));
    }
}
