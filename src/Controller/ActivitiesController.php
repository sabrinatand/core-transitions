<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\FrozenTime;

/**
 * Activities Controller
 *
 * @property \App\Model\Table\ActivitiesTable $Activities
 */
class ActivitiesController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        // $this->Authorization->skipAuthorization(); // keep auth scopes active

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $allowed = ['participant', 'supportworker', 'admin'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('Only participants, support workers, or admins can view activities.'));
            return $this->redirect('/');
        }

        $Participants = $this->fetchTable('Participants');
        $participant = null;
        $participantId = null;

        // ----- Filters -----
        $from = $this->request->getQuery('from') ?: null;
        $to   = $this->request->getQuery('to')   ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;

        // Sanitize filter inputs: enforce 4-digit year (1000–9999), else discard & notify
        $sanitizeDt = function (?string $s): ?string {
            if (!$s) return null;
            // Expect: YYYY-MM-DDTHH:MM
            if (!preg_match('/^(\d{4})-\d{2}-\d{2}T\d{2}:\d{2}$/', $s, $m)) {
                return null;
            }
            $y = (int)$m[1];
            if ($y < 1000 || $y > 9999) {
                return null;
            }
            return $s;
        };
        $rawFrom = $from; $rawTo = $to;
        $from = $sanitizeDt($from);
        $to   = $sanitizeDt($to);
        if (($rawFrom && !$from) || ($rawTo && !$to)) {
            $this->Flash->error(__('Please enter dates with a 4-digit year (1000–9999).'));
        }

        // Who are we viewing?
        if ($role === 'participant') {
            // Map account -> participant
            $participant = $Participants->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['account_id' => $identity->get('id')])
                ->first();
            $participantId = $participant?->id;
            if (!$participant) {
                $this->Flash->error(__('No participant profile found.'));
                return $this->redirect('/');
            }

            // Participant: only their own activities
            $query = $this->Activities->find('recentForParticipant', [
                'participant_id' => (int)$participant->id,
                'from' => $from,
                'to' => $to,
                'goal_id' => $goalId,
            ]);

        } elseif ($role === 'supportworker') {
            // admin/support worker – can pass ?participant_id=#
            $participantId = (int)($this->request->getQuery('participant_id') ?? 0);

            // resolve support worker row (optional context; scopeIndex enforces visibility anyway)
            $SupportWorkers = $this->fetchTable('SupportWorkers');
            $sw = $SupportWorkers->find()
                ->select(['id'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            // NEW: do NOT force-link or redirect if not linked; let scopeIndex decide visibility
            if ($participantId) {
                // If a participant is explicitly selected, narrow to that participant
                $participant = $Participants->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantId])
                    ->first();

                if ($participant) {
                    // Keep your existing finder for participant-specific view
                    $query = $this->Activities->find('recentForParticipant', [
                        'participant_id' => (int)$participant->id,
                        'from' => $from,
                        'to'   => $to,
                        'goal_id' => $goalId,
                    ]);
                } else {
                    $this->Flash->info(__('Selected participant was not found.'));
                    $query = $this->Activities->find()->where(['1 = 0']);
                }

            } else {
                // NEW: No participant filter → show ALL activities visible to this SW
                // (policy scope will include: assigned-today participants OR authored-by-me)
                $query = $this->Activities->find()
                    ->contain(['Goals', 'Milestones', 'SupportWorkers', 'Participants'])
                    ->orderByDesc('Activities.occurred_at')
                    ->orderByDesc('Activities.created');

                if ($goalId) {
                    $query->where(['Activities.goal_id' => (int)$goalId]);
                }
                if ($from) {
                    $query->where(['Activities.occurred_at >=' => $from]);
                }
                if ($to) {
                    $query->where(['Activities.occurred_at <=' => $to]);
                }
            }

        } else {
            // --- ADMIN ---
            $participantId = (int)($this->request->getQuery('participant_id') ?? 0);

            if ($participantId) {
                // Admin filtering by a specific participant (use the same finder)
                $participant = $Participants->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantId])
                    ->first();

                if ($participant) {
                    $query = $this->Activities->find('recentForParticipant', [
                        'participant_id' => (int)$participant->id,
                        'from' => $from,
                        'to' => $to,
                        'goal_id' => $goalId,
                    ]);
                } else {
                    $this->Flash->info(__('Selected participant was not found.'));
                    $query = $this->Activities->find()->where(['1 = 0']);
                }
            } else {
                // Admin with NO participant filter: show ALL activities
                $query = $this->Activities->find()
                    ->contain(['Goals', 'Milestones', 'SupportWorkers', 'Participants'])
                    ->orderByDesc('Activities.occurred_at')
                    ->orderByDesc('Activities.created');

                if ($goalId) {
                    $query->where(['Activities.goal_id' => (int)$goalId]);
                }
                if ($from) {
                    $query->where(['Activities.occurred_at >=' => $from]);
                }
                if ($to) {
                    $query->where(['Activities.occurred_at <=' => $to]);
                }
            }
        }

        // Apply table policy scope (admin: passthrough; SW: assigned-today OR authored; participant: self)
        $query = $this->Authorization->applyScope($query, 'index');

        $activities = $this->paginate($query, ['limit' => 20]);

        // Goals for filter dropdown (include participant_id for filtering logic)
        if ($participant) {
            // Already filtered by the chosen participant
            $goalOptions = $this->Activities->Goals->find()
                ->select(['id','title','participant_id'])
                ->where(['participant_id' => (int)$participant->id])
                ->orderByAsc('title')
                ->all();

        } elseif ($role === 'supportworker') {
            // SHOW ONLY goals that belong to participants actively assigned to this SW (today)

            // Preferred: use your AssignmentAccess service if available
            $activePids = [];
            if (class_exists(\App\Service\Access\AssignmentAccess::class)) {
                $aa = new \App\Service\Access\AssignmentAccess();
                // Implement/ensure this returns int[] of participant IDs for which the SW is "active today"
                if (method_exists($aa, 'activeParticipantIdsByAccount')) {
                    $activePids = (array)$aa->activeParticipantIdsByAccount((int)$identity->get('id'));
                }
            }

            // Fallback (if you don't have the service method): derive active PIDs via a query.
            // Adjust field names/logic to match your schema (e.g., status/active, start_date/end_date).
            if (!$activePids) {
                $SupportWorkers = $this->fetchTable('SupportWorkers');
                $sw = $SupportWorkers->find()
                    ->select(['id'])
                    ->where(['account_id' => $identity->get('id')])
                    ->first();

                if ($sw) {
                    $PSW = $this->fetchTable('ParticipantSupportWorkers');
                    // Example active logic: today within date window and not archived
                    $today = FrozenTime::now()->format('Y-m-d');
                    $activePids = $PSW->find()
                        ->select(['participant_id'])
                        ->where([
                            'support_worker_id' => (int)$sw->id,
                            // Tweak these predicates to your real columns that define "active today":
                            // 'is_active' => true,
                            // 'start_date <=' => $today,
                            // 'end_date IS' => null,
                            // OR 'end_date >=' => $today,
                        ])
                        ->enableHydration(false)
                        ->all()
                        ->extract('participant_id')
                        ->map(fn($v) => (int)$v)
                        ->toList();
                }
            }

            // If no active participants, show an empty goal list (the view still shows "All goals")
            if (empty($activePids)) {
                $goalOptions = $this->Activities->Goals->find()
                    ->select(['id','title','participant_id'])
                    ->where(['1 = 0'])
                    ->all();
            } else {
                $goalOptions = $this->Activities->Goals->find()
                    ->select(['id','title','participant_id'])
                    ->where(['participant_id IN' => $activePids])
                    ->orderByAsc('title')
                    ->all();
            }

        } else {
            // Admin "all": show every goal
            $goalOptions = $this->Activities->Goals->find()
                ->select(['id','title','participant_id'])
                ->orderByAsc('title')
                ->all();
        }



        $participantOptions = null;
        if ($role !== 'participant') {
            if ($role === 'supportworker') {
                $participantOptions = $Participants->find()
                    ->select(['Participants.id','Participants.first_name','Participants.last_name'])
                    ->matching('ParticipantSupportWorkers', function ($q) use ($identity) {
                        return $q->matching('SupportWorkers', function ($q2) use ($identity) {
                            return $q2->where(['SupportWorkers.account_id' => $identity->get('id')]);
                        });
                    })
                    ->orderByAsc('Participants.first_name')
                    ->distinct(['Participants.id'])
                    ->all();
            } else {
                // Admin: all participants
                $participantOptions = $Participants->find()
                    ->select(['id','first_name','last_name'])
                    ->orderByAsc('first_name')
                    ->all();
            }
        }

        $this->set(compact(
            'activities',
            'participant',
            'goalOptions',
            'from',
            'to',
            'goalId',
            'participantOptions'
        ));
    }

    /**
     * View method
     *
     * @param string|null $id Activity id.
     */
    public function view($id = null)
    {
        $activity = $this->Activities->get($id, contain: ['Goals', 'Milestones', 'SupportWorkers', 'Participants', 'Photos']);

        // entity authorization (view)
        $this->Authorization->authorize($activity, 'view');

        $this->set(compact('activity'));
    }

    /**
     * Add method
     */
    public function add()
    {
        $activity  = $this->Activities->newEmptyEntity();
        $identity  = $this->request->getAttribute('identity');
        $role      = strtolower((string)($identity?->get('role') ?? ''));
        $accountId = (int)($identity?->get('id') ?? 0);

        $goalIdQuery        = (int)($this->request->getQuery('goal_id') ?? 0);
        $participantIdQuery = (int)($this->request->getQuery('participant_id') ?? 0);

        $contextGoal        = null;
        $contextParticipant = null;

        // Context by goal (existing behavior)
        if ($goalIdQuery) {
            $contextGoal = $this->Activities->Goals->find()
                ->contain(['Participants'])
                ->where(['Goals.id' => $goalIdQuery])
                ->first();

            if ($contextGoal) {
                $activity->goal_id        = (int)$contextGoal->id;
                $activity->participant_id = (int)$contextGoal->participant_id;
            }
        }

        // NEW: Context by participant (from /activities/add?participant_id=2)
        if (!$contextGoal && $participantIdQuery) {
            $contextParticipant = $this->Activities->Participants->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['Participants.id' => $participantIdQuery])
                ->first();

            if ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }
        }

        // If current user is a support worker, lock the support_worker_id to themselves
        $sw = null;
        if ($role === 'supportworker') {
            $SupportWorkers = $this->fetchTable('SupportWorkers');
            $sw = $SupportWorkers->find()
                ->select(['id'])
                ->where(['account_id' => $accountId])
                ->first();
            if ($sw) {
                $activity->support_worker_id = (int)$sw->id;
            }
        }

        // HARD GUARD on GET: support worker must be actively assigned to locked participant
        if ($role === 'supportworker' && ($contextParticipant || $contextGoal)) {
            $lockedPid = $contextGoal ? (int)$contextGoal->participant_id : (int)$contextParticipant->id;
            $aa = new \App\Service\Access\AssignmentAccess();
            $isAssignedToday = $aa->isAssignedTodayByAccount($accountId, $lockedPid);
            if (!$isAssignedToday) {
                $this->Flash->error(__('You must be actively assigned to this participant to add an activity.'));
                return $this->redirect(['controller' => 'Participants', 'action' => 'view', $lockedPid]);
            }
        }

        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            // Enforce context locks server-side
            if ($contextGoal) {
                $activity->goal_id        = (int)$contextGoal->id;
                $activity->participant_id = (int)$contextGoal->participant_id;
            } elseif ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }

            // Support worker: prevent forging another SW/participant
            if ($role === 'supportworker') {
                if ($sw) {
                    $activity->support_worker_id = (int)$sw->id;
                }
                $pidForCheck = (int)($activity->participant_id ?? 0);
                if ($pidForCheck) {
                    $aa = new \App\Service\Access\AssignmentAccess();
                    $isAssignedToday = $aa->isAssignedTodayByAccount($accountId, $pidForCheck);
                    if (!$isAssignedToday) {
                        $this->Flash->error(__('You must be actively assigned to this participant to add an activity.'));
                        return $this->redirect(['controller' => 'Participants', 'action' => 'view', $pidForCheck]);
                    }
                }
            }

            // Policy authorization (also checks your rules)
            $this->Authorization->authorize($activity, 'add');

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($contextGoal) {
                    return $this->redirect(['controller' => 'NdisGoals', 'action' => 'view', $contextGoal->id]);
                }
                if ($contextParticipant) {
                    return $this->redirect(['controller' => 'Participants', 'action' => 'view', $contextParticipant->id]);
                }
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        // Build option lists
        // If context goal: we lock both goal and participant -> no need to show their selects
        if ($contextGoal) {
            $goals       = []; // locked
            $participants= []; // locked
        } else {
            // If context participant: filter goals to that participant and lock the participant field
            if ($contextParticipant) {
                $goals = $this->Activities->Goals->find(type: 'list')
                    ->where(['participant_id' => (int)$contextParticipant->id])
                    ->orderByAsc('title')
                    ->all();
                $participants = []; // locked in the view
            } else {
                $goals = $this->Activities->Goals->find(type: 'list', options: ['limit' => 200])->all();
                $participants = $this->Activities->Participants->find(type: 'list', options: ['limit' => 200])->all();
            }
        }

        $milestones = $this->Activities->Milestones->find(type: 'list', options: ['limit' => 200])->all();
        $supportWorkers = $this->Activities->SupportWorkers->find(type: 'list', options: ['limit' => 200])->all();

        $this->set(compact('activity', 'contextGoal', 'contextParticipant', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }


    /**
     * Edit method
     *
     * @param string|null $id Activity id.
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []);
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        // NEW: Authorize on GET as well — blocks rendering the edit form if not allowed
        if (!$this->request->is(['patch', 'post', 'put'])) {
            $this->Authorization->authorize($activity, 'edit');
        }

        // Capture originals to prevent tampering by support workers
        $originalParticipantId   = (int)$activity->participant_id;
        $originalSupportWorkerId = (int)$activity->support_worker_id;

        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($role === 'supportworker') {
                // NEW: SW cannot reassign to a different participant
                $activity->participant_id = $originalParticipantId;

                // NEW: lock support_worker_id to the current SW (or fallback to original)
                $SupportWorkers = $this->fetchTable('SupportWorkers');
                $sw = $SupportWorkers->find()
                    ->select(['id'])
                    ->where(['account_id' => $identity->get('id')])
                    ->first();
                $activity->support_worker_id = $sw?->id ?? $originalSupportWorkerId;

                // NEW: hard guard — must be actively assigned TODAY to manage
                $aa = new \App\Service\Access\AssignmentAccess();
                $isAssignedToday = $aa->isAssignedTodayByAccount((int)$identity->get('id'), $originalParticipantId);
                if (!$isAssignedToday) {
                    $this->Flash->error(__('You must be actively assigned to this participant to edit this activity.'));
                    return $this->redirect(['action' => 'view', $activity->id]);
                }
            }

            // entity authorization (edit) — admin OR support worker assigned to the participant
            $this->Authorization->authorize($activity, 'edit');

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        $goals = $this->Activities->Goals->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $milestones = $this->Activities->Milestones->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $supportWorkers = $this->Activities->SupportWorkers->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $participants = $this->Activities->Participants->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('activity', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity id.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activity = $this->Activities->get($id);

        // NEW: hard guard for support workers — must be actively assigned TODAY to manage
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));
        if ($role === 'supportworker') {
            $aa = new \App\Service\Access\AssignmentAccess();
            $isAssignedToday = $aa->isAssignedTodayByAccount((int)$identity->get('id'), (int)$activity->participant_id);
            if (!$isAssignedToday) {
                $this->Flash->error(__('You must be actively assigned to this participant to delete this activity.'));
                return $this->redirect(['action' => 'view', $activity->id]);
            }
        }

        // entity authorization (delete) — admin OR support worker assigned to the participant
        $this->Authorization->authorize($activity, 'delete');

        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function feed()
    {
        $this->request->allowMethod(['get']);
        $this->viewBuilder()->setOption('serialize', ['items']);

        $this->Authorization->skipAuthorization();

        $identity = $this->request->getAttribute('identity');
        if (!$identity || strtolower((string)$identity->get('role')) !== 'participant') {
            $this->set('items', []);
            return;
        }

        $participant = $this->fetchTable('Participants')->find()
            ->select(['id'])
            ->where(['account_id' => $identity->get('id')])
            ->first();

        if (!$participant) {
            $this->set('items', []);
            return;
        }

        $after  = $this->request->getQuery('after') ?: null;
        $from   = $this->request->getQuery('from') ?: null;
        $to     = $this->request->getQuery('to') ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;

        $items = $this->Activities->find('recentForParticipant', [
            'participant_id' => $participant->id,
            'after' => $after, 'from' => $from, 'to' => $to, 'goal_id' => $goalId,
        ])
            ->limit(20)
            ->all()
            ->map(function ($a) {
                return [
                    'id'          => (int)$a->id,
                    'title'       => (string)$a->title,
                    'description' => (string)($a->description ?? ''),
                    'status'      => (string)$a->status,
                    'statusLabel' => (string)($a->status_label ?? $a->status),
                    'goal'        => $a->goal ? ['id' => (int)$a->goal->id, 'title' => (string)$a->goal->title] : null,
                    'occurred_at' => $a->occurred_at ? $a->occurred_at->i18nFormat("yyyy-MM-dd'T'HH:mm:ss") : null,
                ];
            })
            ->toList();

        $this->set(compact('items'));
    }
}
