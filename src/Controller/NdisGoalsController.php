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
        $action = (string)$this->request->getParam('action');
//        if (in_array($action, ['index', 'archived'], true)) {
//            $this->Authorization->skipAuthorization();
//        }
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
    public function index(?int $participantId = null)
    {
        // Start with a proper Query (object) and minimal fields
        $query = $this->NdisGoals->find('active')
            ->select([
                'NdisGoals.id','NdisGoals.participant_id','NdisGoals.title',
                'NdisGoals.description','NdisGoals.status','NdisGoals.target_date'
            ])
            ->contain([
                'Participants' => fn($q) => $q->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ]);

        // Resolve requestedPid from URL param or querystring
        $requestedPid = $participantId;
        if ($requestedPid === null) {
            $qid = $this->request->getQuery('participant_id');
            $requestedPid = (is_numeric($qid) && (int)$qid > 0) ? (int)$qid : null;
        }

        // If a participant is explicitly requested, authorize the Participant entity (not an id)
        if ($requestedPid !== null) {
            $participant = $this->NdisGoals->Participants->get($requestedPid, ['fields' => ['id']]);
            $this->Authorization->authorize($participant, 'view'); // throws 403 if not allowed
            $query->where(['NdisGoals.participant_id' => $requestedPid]);
        }

        // Apply table policy scope (admin sees all; SW sees assigned-today; participant sees self)
        $query = $this->Authorization->applyScope($query, 'index');

        $ndisGoals = $this->paginate($query);

        // Optional: compute can_edit using policy (source of truth)
        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $this->set(compact('ndisGoals'));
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
        //entity-level authorization (prevents URL tampering)
        $this->Authorization->authorize($ndisGoal, 'view');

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
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $Participants = $this->NdisGoals->Participants;

        // Build participant list
        $listQuery = $Participants->find('list', [
            'keyField'   => 'id',
            'valueField' => function ($row) {
                $name = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                return $name !== '' ? $name : ('#' . $row->id);
            },
        ])->orderAsc('first_name')->orderAsc('last_name');

        // Restrict list for Support Workers to their allocated participants
        if ($role === 'supportworker') {
            $sw = $this->fetchTable('SupportWorkers')
                ->find()
                ->select(['id'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            if ($sw) {
                if ($Participants->hasAssociation('ParticipantSupportWorkers')) {
                    $listQuery = $listQuery
                        ->matching('ParticipantSupportWorkers', function ($q) use ($sw) {
                            return $q->where(['ParticipantSupportWorkers.support_worker_id' => $sw->id]);
                        })
                        ->distinct(['Participants.id']);
                } elseif ($Participants->hasAssociation('SupportWorkers')) {
                    // fallback if you use a direct belongsToMany('SupportWorkers')
                    $listQuery = $listQuery
                        ->matching('SupportWorkers', fn($q) => $q->where(['SupportWorkers.id' => $sw->id]))
                        ->distinct(['Participants.id']);
                } else {
                    // no association available => show none
                    $listQuery = $listQuery->where(['1 = 0']);
                }
            } else {
                // no SW profile => show none
                $listQuery = $listQuery->where(['1 = 0']);
            }
        }

        $participants = $listQuery->all(); // this is what the view uses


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

            // If SW: ensure the locked participant is one they are allowed to see
            if ($role === 'supportworker') {
                $allowedIds = array_map('intval', array_keys($participants->toArray()));
                if (!in_array((int)$lockedParticipant->id, $allowedIds, true)) {
                    $this->Flash->error(__('You are not allowed to create goals for this participant.'));
                    return $this->redirect(['controller' => 'Participants', 'action' => 'index']);
                }
            }
        }

        $ndisGoal = $this->NdisGoals->newEmptyEntity();
        if ($lockedParticipant) {
            $ndisGoal->participant_id = $lockedParticipant->id;
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($lockedParticipant) {
                // keep it locked
                $data['participant_id'] = $lockedParticipant->id;
            }

            // If SW: enforce that submitted participant is allowed
            if ($role === 'supportworker') {
                $allowedIds = array_map('intval', array_keys($participants->toArray()));
                if (!in_array((int)($data['participant_id'] ?? 0), $allowedIds, true)) {
                    $this->Flash->error(__('You are not allowed to create goals for this participant.'));
                    return $this->redirect($this->referer(['action' => 'index'], true));
                }
            }

            // Whitelist expected fields
            $allowedFields = ['participant_id','title','description','status','target_date','difficulty'];
            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $data,
                ['fields' => $allowedFields, 'validate' => 'default']
            );
            $this->Authorization->authorize($ndisGoal, 'add');

            if ($this->NdisGoals->save($ndisGoal)) {
                $this->Flash->success(__('The goal has been saved.'));
                if ($lockedParticipant) {
                    return $this->redirect(['controller' => 'Participants', 'action' => 'view', $lockedParticipant->id]);
                }
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__('The goal could not be saved. Please, fix the errors and try again.'));
        }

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
        $ndisGoal = $this->NdisGoals->get($id, [
            'contain' => ['Participants' => fn($q) => $q->select(['id','first_name','last_name'])],
            'fields'  => ['id','participant_id','title','status','difficulty','target_date','description'],
        ]);

        // central authorization
        $this->Authorization->authorize($ndisGoal, 'edit');

        $backUrl = $this->request->getQuery('redirect')
            ?: $this->request->referer(true)
                ?: ['action' => 'index'];

//        $identity = $this->request->getAttribute('identity');
//        $role     = strtolower((string)($identity?->get('role') ?? ''));
        $isAjax   = $this->request->is('ajax');
//
//        // --- Authorization ---
//        if ($role !== 'admin') {
//            if ($role !== 'supportworker') {
//                if ($isAjax) return $this->response->withStatus(403);
//                $this->Flash->error(__('Only admins or assigned support workers can edit goals.'));
//                return $this->redirect($backUrl);
//            }
//            $swId = $this->fetchTable('SupportWorkers')->find()
//                ->select(['id'])->where(['account_id' => $identity?->get('id')])->first()?->id;
//            if (!$swId) {
//                if ($isAjax) return $this->response->withStatus(403);
//                $this->Flash->error(__('Only admins or assigned support workers can edit goals.'));
//                return $this->redirect($backUrl);
//            }
//            $today = \Cake\I18n\FrozenDate::today();
//            $assigned = $this->fetchTable('ParticipantSupportWorkers')->exists([
//                'participant_id'    => $ndisGoal->participant_id,
//                'support_worker_id' => $swId,
//                'start_date <='     => $today,
//                'OR' => [['end_date IS' => null], ['end_date >=' => $today]],
//            ]);
//            if (!$assigned) {
//                if ($isAjax) return $this->response->withStatus(403);
//                $this->Flash->error(__('Only the support worker currently assigned to this participant can edit this goal.'));
//                return $this->redirect($backUrl);
//            }
//        }

        // --- GET: serve popup partial only for AJAX; otherwise bounce back ---
        if ($this->request->is('get')) {
            if ($isAjax) {
                $this->viewBuilder()->disableAutoLayout();
                $this->set(compact('ndisGoal'));
                return $this->render('edit_form'); // templates/NdisGoals/edit_form.php
            }
            return $this->redirect($backUrl);
        }

        // --- SUBMIT ---
        if ($this->request->is(['patch','post','put'])) {
            $data = $this->request->getData();

            unset($data['participant_id']);              // anti-tamper
            $ndisGoal->setAccess('participant_id', false);

            $allowed = ['title','description','status','target_date','difficulty'];
            $ndisGoal = $this->NdisGoals->patchEntity($ndisGoal, $data, [
                'fields'   => $allowed,
                'validate' => 'default',
            ]);

            if ($this->NdisGoals->save($ndisGoal)) {
                if ($isAjax) {
                    return $this->response
                        ->withType('json')
                        ->withStringBody(json_encode(['success' => true, 'id' => $ndisGoal->id]));
                }
                $this->Flash->success(__('Goal updated successfully.'));
                return $this->redirect($backUrl);
            }

            // === Validation errors: return JSON (422), no template render ===
            if ($isAjax) {
                return $this->response
                    ->withType('json')
                    ->withStatus(422)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'errors'  => $ndisGoal->getErrors(), // ['title'=>[['_empty'=>'...'], ...]]
                    ]));
            }

            $this->Flash->error(__('The goal could not be updated. Please, fix the errors and try again.'));
            return $this->redirect($backUrl);
        }

        return $this->redirect($backUrl);
    }


    /** Small helper to reduce duplication */
    private function redirectWithError($url, $msg)
    {
        $this->Flash->error($msg);
        return $this->redirect($url);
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
        $this->Authorization->authorize($ndisGoal, 'delete');

//        $identity = $this->request->getAttribute('identity');
//        $role = strtolower((string)($identity?->get('role') ?? ''));

//        if ($role !== 'admin') {
//            if ($role !== 'supportworker') {
//                $this->Flash->error(__('You are not allowed to delete this goal.'));
//                return $this->redirect($this->referer(['action' => 'index'], true));
//            }
//
//            $swId = $this->fetchTable('SupportWorkers')
//                ->find()
//                ->select(['id'])
//                ->where(['account_id' => $identity->get('id')])
//                ->first()?->id;
//
//
//
//            if (!$swId) {
//                $this->Flash->error(__('You are not allowed to delete this goal.'));
//                return $this->redirect($this->referer(['action' => 'index'], true));
//            }

//            $today = \Cake\I18n\FrozenDate::today();
//            $assigned = $this->fetchTable('ParticipantSupportWorkers')->exists([
//                'participant_id'    => $ndisGoal->participant_id,
//                'support_worker_id' => $swId,
//                'start_date <='     => $today,
//                'OR' => [
//                    ['end_date IS' => null],
//                    ['end_date >=' => $today],
//                ],
//            ]);
//
//            if (!$assigned) {
//                $this->Flash->error(__('You are not allowed to delete this goal.'));
//                return $this->redirect($this->referer(['action' => 'index'], true));
//            }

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

    protected function assignedParticipantIds(): array
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        if ($role !== 'supportworker') {
            \Cake\Log\Log::debug('[SW_ASSIGN] not a supportworker, skip.');
            return [];
        }

        $accountId = $identity?->get('id');
        $swId = $this->fetchTable('SupportWorkers')
            ->find()
            ->select(['id'])
            ->where(['account_id' => $accountId])
            ->first()?->id;

        \Cake\Log\Log::debug('[SW_ASSIGN] role=' . $role . ' accountId=' . $accountId . ' swId=' . ($swId ?? 'null'));

        if (!$swId) {
            return [];
        }

        $today = \Cake\I18n\FrozenDate::today();
        $rows = $this->fetchTable('ParticipantSupportWorkers')->find()
            ->select(['participant_id'])
            ->where([
                'support_worker_id' => $swId,
                'start_date <='     => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ])
            ->enableHydration(false)
            ->all();

        $ids = array_values(array_unique(array_map(fn($r) => (int)$r['participant_id'], $rows->toArray())));
        \Cake\Log\Log::debug('[SW_ASSIGN] assignedIds=' . json_encode($ids));

        return $ids;
    }
    private function identityParticipantId(): ?int
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity) {
            return null;
        }
        $pid = $identity->get('participant_id');
        if ($pid) {
            return (int)$pid;
        }
        return $this->fetchTable('Participants')->find()
            ->select(['id'])
            ->where(['account_id' => $identity->get('id')])
            ->first()?->id ?? null;
    }


    private function canViewParticipantGoals(int $participantId): bool
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'participant') {
            return $this->identityParticipantId() === $participantId;
        }

        if ($role === 'supportworker') {

            $swId = $this->fetchTable('SupportWorkers')->find()
                ->select(['id'])
                ->where(['account_id' => $identity?->get('id')])
                ->first()?->id;

            if (!$swId) {
                return false;
            }

            $today = $this->todayMel();
            return $this->fetchTable('ParticipantSupportWorkers')->exists([
                'participant_id'    => $participantId,
                'support_worker_id' => $swId,
                'start_date <='     => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ]);
        }

        // guardian
        // if ($role === 'guardian') {
        //     return $this->fetchTable('GuardiansParticipants')->exists([
        //         'guardian_id'   => < guardian id>,
        //         'participant_id'=> $participantId,
        //     ]);
        // }

        return false;
    }

    public function archived(?int $participantId = null)
    {
        $query = $this->NdisGoals->find('archived')
            ->select([
                'NdisGoals.id','NdisGoals.participant_id','NdisGoals.title',
                'NdisGoals.description','NdisGoals.status','NdisGoals.target_date'
            ])
            ->contain([
                'Participants' => fn($q) => $q->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ]);

        $requestedPid = $participantId ?? (is_numeric($this->request->getQuery('participant_id') ?? null)
            ? (int)$this->request->getQuery('participant_id') : null);

        if ($requestedPid !== null) {
            $participant = $this->NdisGoals->Participants->get($requestedPid, ['fields' => ['id']]);
            $this->Authorization->authorize($participant, 'view'); // 403 if not allowed
            $query->where(['NdisGoals.participant_id' => $requestedPid]);
        }

        $query = $this->Authorization->applyScope($query, 'archived');

        $ndisGoals = $this->paginate($query);

        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $this->set(compact('ndisGoals'));
        $this->render('archived');
    }



//    public function archived(?int $participantId = null)
//    {
//        $identity = $this->request->getAttribute('identity');
//        $role     = strtolower((string)($identity?->get('role') ?? ''));
//
//        $requestedPid = $participantId ?? (int)($this->request->getQuery('participant_id') ?? 0) ?: null;
//
//        $query = $this->NdisGoals->find('archived')->contain(['Participants']);
//
//        if ($requestedPid !== null) {
//            if (method_exists($this, 'canViewParticipantGoals') && !$this->canViewParticipantGoals((int)$requestedPid)) {
//                $this->Flash->error(__('You are not allowed to view this participant’s goals.'));
//                return $this->redirect(['controller' => 'Pages', 'action' => 'home']);
//            }
//            $query->where(['NdisGoals.participant_id' => (int)$requestedPid]);
//        } else {
//            if ($role === 'admin') {
//            } elseif ($role === 'supportworker') {
//                $assignedIds = $this->assignedParticipantIds();
//                $query = $assignedIds
//                    ? $query->where(['NdisGoals.participant_id IN' => $assignedIds])
//                    : $query->where(['1 = 0']);
//            } elseif ($role === 'participant') {
//                $selfPid = method_exists($this, 'identityParticipantId') ? $this->identityParticipantId() : ($identity?->get('participant_id') ?? null);
//                $query = $selfPid
//                    ? $query->where(['NdisGoals.participant_id' => $selfPid])
//                    : $query->where(['1 = 0']);
//            } else {
//                $query = $query->where(['1 = 0']);
//            }
//        }
//        // URL Tampering
//        $query = $this->Authorization->applyScope($query, 'archived');
//
//        $ndisGoals = $this->paginate($query);
//
//        $isAdmin = ($role === 'admin');
//        $editablePidMap = [];
//        if ($role === 'supportworker') {
//            foreach ($this->assignedParticipantIds() as $pid) {
//                $editablePidMap[(string)$pid] = true;
//            }
//        }
//        foreach ($ndisGoals as $g) {
//            $pidKey = (string)($g->participant_id ?? '');
//            $g->set('can_edit', $isAdmin || ($pidKey !== '' && !empty($editablePidMap[$pidKey])));
//        }
//
//        $this->set(compact('ndisGoals', 'role'));
//        $this->render('archived');
//    }

    public function archive($id = null)
    {
        $this->request->allowMethod(['post', 'patch', 'put']);

        $goal = $this->NdisGoals->get($id, ['fields' => ['id', 'participant_id', 'is_archived']]);
        $this->Authorization->authorize($goal, 'archive');

//        $identity = $this->request->getAttribute('identity');
//        $role     = strtolower((string)($identity?->get('role') ?? ''));
//        $allowed  = false;
//
//        if ($role === 'admin') {
//            $allowed = true;
//        } elseif ($role === 'supportworker') {
//            $swId = $this->fetchTable('SupportWorkers')->find()->select(['id'])
//                ->where(['account_id' => $identity?->get('id')])->first()?->id;
//
//            if ($swId) {
//                $today = method_exists($this, 'todayMel') ? $this->todayMel() : \Cake\I18n\FrozenDate::today();
//                $allowed = $this->fetchTable('ParticipantSupportWorkers')->exists([
//                    'participant_id'    => $goal->participant_id,
//                    'support_worker_id' => $swId,
//                    'start_date <='     => $today,
//                    'OR' => [
//                        ['end_date IS' => null],
//                        ['end_date >=' => $today],
//                    ],
//                ]);
//            }
//        }
//
//        if (!$allowed) {
//            $this->Flash->error(__('You are not allowed to archive this goal.'));
//            return $this->redirect($this->referer(['action' => 'index'], true));
//        }

        $goal->is_archived = 1;
        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('Goal archived Successfully.'));
        } else {
            $this->Flash->error(__('Failed to archive the goal.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    public function unarchive($id = null)
    {
        $this->request->allowMethod(['post', 'patch', 'put']);

        $goal = $this->NdisGoals->get($id, ['fields' => ['id', 'participant_id', 'is_archived']]);
        $this->Authorization->authorize($goal, 'unarchive');

//        $identity = $this->request->getAttribute('identity');
//        $role     = strtolower((string)($identity?->get('role') ?? ''));
//        $allowed  = false;
//
//        if ($role === 'admin') {
//            $allowed = true;
//        } elseif ($role === 'supportworker') {
//            $swId = $this->fetchTable('SupportWorkers')->find()->select(['id'])
//                ->where(['account_id' => $identity?->get('id')])->first()?->id;
//
//            if ($swId) {
//                $today = method_exists($this, 'todayMel') ? $this->todayMel() : \Cake\I18n\FrozenDate::today();
//                $allowed = $this->fetchTable('ParticipantSupportWorkers')->exists([
//                    'participant_id'    => $goal->participant_id,
//                    'support_worker_id' => $swId,
//                    'start_date <='     => $today,
//                    'OR' => [
//                        ['end_date IS' => null],
//                        ['end_date >=' => $today],
//                    ],
//                ]);
//            }
//        }
//
//        if (!$allowed) {
//            $this->Flash->error(__('You are not allowed to unarchive this goal.'));
//            return $this->redirect($this->referer(['action' => 'index'], true));
//        }

        $goal->is_archived = 0;
        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('Goal unarchived.'));
        } else {
            $this->Flash->error(__('Failed to unarchive the goal.'));
        }

        return $this->redirect($this->referer(['action' => 'archived'], true));
    }



}
