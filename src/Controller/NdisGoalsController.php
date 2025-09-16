<?php
declare(strict_types=1);

namespace App\Controller;
use App\Service\Access\AssignmentAccess;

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
        $action = (string)$this->request->getParam('action');

        // Guardians cannot add/edit goals
        if (in_array($action, ['add', 'edit'], true) && $role === 'guardian') {
            $this->Flash->error(__('Guardians are not allowed to modify goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }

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

        $guardianIds = [];
        if ($role === 'guardian') {
            $guardianIds = (new AssignmentAccess())
                ->guardianParticipantIdsByAccount((int)$identity->get('id'));
        }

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
            if ($role === 'guardian') {
                if (!in_array($requestedPid, $guardianIds, true)) {
                    // Why: prevent access to non-linked participant
                    $this->Flash->error(__('You are not linked to this participant.'));
                    return $this->redirect(['action' => 'index']);
                }
                // Skip authorize() here; some AccountsPolicy variants don’t handle guardian view.
            } else {
                $participant = $this->NdisGoals->Participants->get($requestedPid, fields: ['id']);
                $this->Authorization->authorize($participant, 'view');
            }
            $query->where(['NdisGoals.participant_id' => $requestedPid]);
        } elseif ($role === 'guardian') {
            // Limit guardian to their linked participants when no specific participant selected
            $query->where(['NdisGoals.participant_id IN' => $guardianIds ?: [0]]);
        }

        // apply table policy
        $query = $this->Authorization->applyScope($query, 'index');

        $ndisGoals = $this->paginate($query);

        // build participants dropdown
        $participants = [];
        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;

            $listQuery = $Participants->find('participants')
                ->select(['id','first_name','last_name'])
                ->orderByAsc('first_name')
                ->orderByAsc('last_name')
                ->groupBy('id');

            if ($role === 'guardian') {
                // Why: only show guardian-linked participants in dropdown
                $listQuery->where(['Participants.id IN' => $guardianIds ?: [0]]);
            } else {
                $listQuery = $this->Authorization->applyScope($listQuery, 'index');
            }

            $participants = $listQuery->all()
                ->combine('id', fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')))
                ->toArray();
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
            ->contain([
                'Participants',
                'Activities' => function($q){
                    return $q->select([
                        'id',
                        'title',
                        'status',
                        'start_time',
                        'finish_time',
                        'goal_id'
                    ])
                        ->orderByAsc('start_time');
                }
            ])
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
        $participant_id = $participant_id ?? $this->request->getQuery('participant_id');
        $redirectUrl    = $this->request->getQuery('redirect') ?? $this->referer(['action' => 'index'], true);

        $ndisGoal = $this->NdisGoals->newEmptyEntity();

        $Participants = $this->NdisGoals->Participants;
        $participants = $Participants->find()
            ->select(['id','first_name','last_name'])
            ->orderByAsc('first_name')
            ->orderByAsc('last_name')
            ->all()
            ->combine('id', fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')))
            ->toArray();

        $lockedParticipant = null;
        if ($participant_id && array_key_exists($participant_id, $participants)) {
            $ndisGoal->participant_id = $participant_id;
            $lockedParticipant = $Participants->get($participant_id);
        }

        if ($this->request->is('post')) {
            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $this->request->getData(),
                ['fields' => ['participant_id','title','description','status','target_date','difficulty']]
            );

            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The goal has been saved.'));
                return $this->redirect(
                    $this->request->getData('redirect') ?: ['controller'=>'Participants','action'=>'view',$ndisGoal->participant_id]
                );
            }

            $this->Flash->error(__('The goal could not be saved. Please, try again.'));
        }

        $this->set(compact('ndisGoal','participants','lockedParticipant','redirectUrl'));
    }

    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $ndisGoal = $this->NdisGoals->get($id, contain: ['Participants']);
        $this->Authorization->authorize($ndisGoal, 'edit');

        $Participants = $this->NdisGoals->Participants;
        $listQuery = $Participants->find('participants')
            ->select(['id','first_name','last_name'])
            ->orderByAsc('first_name')
            ->orderByAsc('last_name')
            ->groupBy('id');

        $listQuery = $this->Authorization->applyScope($listQuery, 'index');

        $participants = $listQuery->all()
            ->combine('id', fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')))
            ->toArray();

        if ($this->request->is(['patch','post','put'])) {
            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $this->request->getData(),
                ['fields' => ['participant_id','title','description','status','target_date','difficulty']]
            );

            if ($this->NdisGoals->save($ndisGoal)) {
                // Always set the flash; AJAX flows won’t render a layout, but the next full page will.
                $msg = __('The goal "{0}" was updated.', (string)$ndisGoal->title);
                $this->Flash->success($msg);

                if ($this->request->is('ajax')) {
                    // Why: give the client a toast payload even without a layout.
                    return $this->response
                        ->withHeader('X-Flash', $msg)
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => true,
                            'id'      => $ndisGoal->id,
                            'message' => $msg,
                        ]));
                }

                return $this->redirect(['action' => 'index']);
            }

            if ($this->request->is('ajax')) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(422)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'errors'  => $ndisGoal->getErrors(),
                        'message' => __('The goal could not be updated. Please, try again.')
                    ]));
            }

            $this->Flash->error(__('The goal could not be updated. Please, try again.'));
        }

        $backUrl = $this->referer(['action' => 'index'], true);

        $this->set(compact('ndisGoal', 'participants', 'backUrl'));

        if ($this->request->is('ajax') || $this->request->getQuery('modal')) {
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('edit');
        }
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
