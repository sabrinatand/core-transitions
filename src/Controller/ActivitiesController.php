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
        // Blocks field list tampering / hidden field tricks, etc.
        $this->loadComponent('FormProtection');
    }

    // NEW: helper to decide if a goal is active for creating activities
    // Active = not archived AND goal status NOT completed
    private function isGoalActive(object $goal = null): bool
    {
        if (!$goal) return false;
        if ((int)($goal->is_archived ?? 0) === 1) return false;
        $st = (string)($goal->status ?? '');
        return in_array($st, ['planned','in_progress','on_hold'], true);
    }

    /**
     * Index method
     */
    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $allowed = ['participant', 'supportworker', 'admin'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('Only participants, support workers, or admins can view activities.'));
            return $this->redirect('/');
        }

        $Accounts = $this->fetchTable('Accounts');
        $participant = null;

        // ----- Filters -----
        $from = $this->request->getQuery('from') ?: null;
        $to = $this->request->getQuery('to') ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;
        $isMilestone = $this->request->getQuery('is_milestone') ?? null;
        $participantIdQuery = (int)($this->request->getQuery('participant_id') ?? 0);

        // NEW: search term (title only)
        $qRaw = trim((string)($this->request->getQuery('q') ?? ''));
        $q = $qRaw === '' ? null : $qRaw;
        $like = $q ? '%' . addcslashes($q, '%_') . '%' : null;

        // Sanitize filter inputs
        $sanitizeDt = function (?string $s): ?string {
            if (!$s) return null;
            if (!preg_match('/^(\d{4})-\d{2}-\d{2}T\d{2}:\d{2}$/', $s, $m)) {
                return null;
            }
            $y = (int)$m[1];
            if ($y < 1000 || $y > 9999) {
                return null;
            }
            return $s;
        };
        $from = $sanitizeDt($from);
        $to = $sanitizeDt($to);

        // Who are we viewing?
        if ($role === 'participant') {
            $participant = $Accounts->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['id' => $identity->get('id'), 'role' => 'participant'])
                ->first();

            if (!$participant) {
                $this->Flash->error(__('No participant profile found.'));
                return $this->redirect('/');
            }

            $query = $this->Activities->find('recentForParticipant', [
                'participant_id' => (int)$participant->id,
                'from' => $from,
                'to' => $to,
                'goal_id' => $goalId,
            ])->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates']);

        } elseif ($role === 'supportworker') {
            $query = $this->Activities->find()
                ->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates'])
                ->where(['Activities.account_id' => (int)$identity->get('id')])
                ->orderByDesc('Activities.activity_date')
                ->orderByDesc('Activities.created');

            if ($goalId) {
                $query->where(['Activities.goal_id' => (int)$goalId]);
            }
            if ($from) {
                $query->where(['Activities.activity_date >=' => $from]);
            }
            if ($to) {
                $query->where(['Activities.activity_date <=' => $to]);
            }

        } elseif ($role === 'admin') {
            if ($participantIdQuery) {
                $participant = $Accounts->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantIdQuery, 'role' => 'participant'])
                    ->first();

                if ($participant) {
                    $query = $this->Activities->find('recentForParticipant', [
                        'participant_id' => (int)$participant->id,
                        'from' => $from,
                        'to' => $to,
                        'goal_id' => $goalId,
                    ])->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates']);
                } else {
                    $this->Flash->info(__('Selected participant was not found.'));
                    $query = $this->Activities->find()->where(['1 = 0']);
                }
            } else {
                $query = $this->Activities->find()
                    ->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates'])
                    ->orderByDesc('Activities.activity_date')
                    ->orderByDesc('Activities.created');

                if ($goalId) {
                    $query->where(['Activities.goal_id' => (int)$goalId]);
                }
                if ($from) {
                    $query->where(['Activities.activity_date >=' => $from]);
                }
                if ($to) {
                    $query->where(['Activities.activity_date <=' => $to]);
                }
            }
        }

        if ($isMilestone !== null && $isMilestone !== '') {
            $query->where(['Activities.is_milestone' => (int)$isMilestone]);
        }

        // Apply "search by title only"
        if ($q) {
            $conn = $this->Activities->getConnection();
            $driver = $conn->getDriver();
            $query->where(function ($exp) use ($driver, $like) {
                if ($driver instanceof \Cake\Database\Driver\Postgres) {
                    return $exp->ilike('Activities.title', $like);
                }
                return $exp->like('Activities.title', $like);
            });
        }

        $query = $this->Authorization->applyScope($query, 'index');
        $activities = $this->paginate($query, ['limit' => 20]);

        // Goals
        if ($participant) {
            $goalOptions = $this->Activities->NdisGoals->find()
                ->select(['id', 'title', 'participant_id'])
                ->where(['participant_id' => (int)$participant->id])
                ->orderByAsc('title')
                ->all();
        } else {
            $goalOptions = $this->Activities->NdisGoals->find()
                ->select(['id', 'title', 'participant_id'])
                ->orderByAsc('title')
                ->all();
        }

        $participantOptions = null;
        if ($role !== 'participant') {
            $participantOptions = $Accounts->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->all();
        }

        $viewMode = (string)($this->request->getQuery('view') ?? 'cards');
        $this->set(compact(
            'activities',
            'participant',
            'goalOptions',
            'from',
            'to',
            'goalId',
            'participantOptions',
            'viewMode',
            'isMilestone'
        ));
    }


    /**
     * View method
     */
    public function view($id = null)
    {
        $activity = $this->Activities->get($id, contain: [
            'NdisGoals',
            'Accounts',
            'Participants',   // Accounts as participants
            'SupportWorkers', // Accounts as support workers
            'ProgressUpdates' => ['Accounts']
        ]);
        $this->Authorization->authorize($activity, 'view');
        $queryParams = $this->request->getQueryParams();
        $backUrl = !empty($queryParams)
            ? ['action' => 'index', '?' => $queryParams]
            : $this->referer(['action' => 'index'], true);
        $this->set(compact('activity', 'backUrl'));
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
        $viewMode           = (string)($this->request->getQuery('view') ?? 'cards');

        $contextGoal        = null;
        $contextParticipant = null;

        // Preselect via context (goal takes precedence)
        if ($goalIdQuery) {
            $contextGoal = $this->Activities->NdisGoals->find()
                ->where(['NdisGoals.id' => $goalIdQuery])
                ->contain(['Participants'])
                ->first();

            // NEW: reject inactive goal context
            if ($contextGoal && !$this->isGoalActive($contextGoal)) {
                $this->Flash->error(__('You cannot add activities to an inactive goal.'));
                $contextGoal = null;
            }

            if ($contextGoal) {
                $activity->goal_id        = (int)$contextGoal->id;
                $activity->participant_id = (int)$contextGoal->participant_id;
            }
        }

        if (!$contextGoal && $participantIdQuery) {
            $contextParticipant = $this->fetchTable('Accounts')->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['id' => $participantIdQuery, 'role' => 'participant'])
                ->first();
            if ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }
        }

        // Lock SW for supportworker role
        if ($role === 'supportworker') {
            $activity->account_id = $accountId;
        }

        // Default status on initial GET
        if ($this->request->is('get')) {
            $activity->status = $activity->status ?: 'scheduled';
        }

        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            // Re-enforce context selections
            if ($contextGoal) {
                $activity->goal_id        = (int)$contextGoal->id;
                $activity->participant_id = (int)$contextGoal->participant_id;
            } elseif ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }

            if ($role === 'supportworker') {
                // keep locked to current SW
                $activity->account_id = $accountId;
            }

            // NEW: Guard against tampering: ensure goal_id points to an ACTIVE goal
            if (!empty($activity->goal_id)) {
                $goal = $this->Activities->NdisGoals->find()
                    ->select(['id','participant_id','is_archived','status'])
                    ->where(['id' => (int)$activity->goal_id])
                    ->first();

                if (!$goal || !$this->isGoalActive($goal)) {
                    $this->Flash->error(__('The selected goal is inactive. Please choose an active goal.'));
                    return $this->redirect($this->request->getRequestTarget());
                }

                // Ensure participant_id matches goal’s participant (if provided)
                if (!empty($activity->participant_id) && (int)$activity->participant_id !== (int)$goal->participant_id) {
                    $this->Flash->error(__('The selected goal does not belong to the chosen participant.'));
                    return $this->redirect($this->request->getRequestTarget());
                }
            }

            $this->Authorization->authorize($activity, 'add');

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($contextGoal) {
                    return $this->redirect([
                        'controller' => 'NdisGoals',
                        'action' => 'view',
                        $contextGoal->id,
                        '?' => ['view' => $viewMode]
                    ]);
                }
                if ($contextParticipant) {
                    return $this->redirect([
                        'controller' => 'Accounts',
                        'action' => 'view',
                        $contextParticipant->id,
                        '?' => ['view' => $viewMode]
                    ]);
                }
                return $this->redirect(['action' => 'index', '?' => ['view' => $viewMode]]);
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        // ------- Build dropdown lists -------
        if ($role === 'supportworker') {
            // Participants only those assigned to this SW
            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
            ])
                ->matching('ParticipantSupportWorkers', function ($q) use ($accountId) {
                    return $q->where(['ParticipantSupportWorkers.account_id' => $accountId]);
                })
                ->where(['Accounts.role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();

            // Goals only for those participants (NEW: only active goals)
            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title',
            ])
                ->where([
                    'participant_id IN' => array_keys($participants) ?: [0],
                    'is_archived' => 0,
                    'status IN' => ['planned','in_progress','on_hold'],
                ])
                ->orderByAsc('title')
                ->toArray();

            // SW list locked to self (still render a hidden or disabled select in the view)
            $supportWorkers = [
                $accountId => trim(($identity->get('first_name') ?? '') . ' ' . ($identity->get('last_name') ?? '')),
            ];
        } else {
            // Admin (and others): full sets
            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
            ])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();

            // NEW: Goals list only active
            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title',
            ])
                ->where([
                    'is_archived' => 0,
                    'status IN' => ['planned','in_progress','on_hold'],
                ])
                ->orderByAsc('title')
                ->toArray();

            $supportWorkers = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
            ])
                ->where(['role' => 'supportworker'])
                ->orderByAsc('first_name')
                ->toArray();
        }

        // ------- Build client-side maps for filtering -------
        // 1) Support Worker -> Participants they’re assigned to
        $swParticipantsMap = [];
        try {
            $PSW = $this->fetchTable('ParticipantSupportWorkers');
            $rows = $PSW->find()
                ->select(['participant_id','account_id'])
                ->all();
            foreach ($rows as $r) {
                $swId = (int)$r->account_id;      // SW id
                $pid  = (int)$r->participant_id;  // participant id
                // keep only ids present in the current participant list
                if (!array_key_exists($pid, $participants)) {
                    continue;
                }
                $swParticipantsMap[$swId] ??= [];
                $swParticipantsMap[$swId][] = $pid;
            }
        } catch (\Throwable $e) {
            // If the table isn’t available, fail gracefully (JS will just not filter)
            $swParticipantsMap = [];
        }

        // 2) Participant -> Goals (NEW: only active goals)
        $participantGoalsMap = [];
        $goalRows = $this->Activities->NdisGoals->find()
            ->select(['id','participant_id'])
            ->where([
                'is_archived' => 0,
                'status IN' => ['planned','in_progress','on_hold'],
            ])
            ->all();
        foreach ($goalRows as $g) {
            $pid = (int)$g->participant_id;
            $gid = (int)$g->id;
            // keep only ids present in the current goal list
            if (!array_key_exists($gid, $goals)) {
                continue;
            }
            $participantGoalsMap[$pid] ??= [];
            $participantGoalsMap[$pid][] = $gid;
        }

        $backUrl = $this->request->getQuery('back')
            ?? $this->referer(['action' => 'index', '?' => ['view' => $viewMode]], true);

        $this->set(compact(
            'activity',
            'backUrl',
            'contextGoal',
            'contextParticipant',
            'goals',
            'supportWorkers',
            'participants',
            'role',
            'accountId',
            'identity',
            'viewMode',
            'swParticipantsMap',
            'participantGoalsMap'
        ));
    }

    /**
     * Edit method
     */
    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []); // keep as-is
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));
        $accountId = (int)($identity?->get('id') ?? 0);
        $viewMode  = (string)($this->request->getQuery('view') ?? 'cards');

        $this->Authorization->authorize($activity, 'edit');

        $originalParticipantId   = (int)$activity->participant_id;
        $originalSupportWorkerId = (int)$activity->support_worker_id;

        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($role === 'supportworker') {
                $activity->participant_id    = $originalParticipantId;
                $activity->support_worker_id = $accountId ?: $originalSupportWorkerId;
            }

            // If goal_id was changed, only allow changing to an ACTIVE goal.
            // Keeping an existing inactive link is okay for history.
            if ($activity->isDirty('goal_id') && !empty($activity->goal_id)) {
                $newGoal = $this->Activities->NdisGoals->find()
                    ->select(['id','participant_id','is_archived','status'])
                    ->where(['id' => (int)$activity->goal_id])
                    ->first();

                // Must belong to the activity's participant AND be active
                $belongs = $newGoal && (int)$newGoal->participant_id === (int)$activity->participant_id;
                $isActive = $newGoal && $this->isGoalActive($newGoal);

                if (!$belongs) {
                    $this->Flash->error(__('The selected goal does not belong to the participant.'));
                    return $this->redirect($this->request->getRequestTarget());
                }
                if (!$isActive) {
                    $this->Flash->error(__('You can only assign an active goal.'));
                    return $this->redirect($this->request->getRequestTarget());
                }
            }

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                $backUrl = $this->request->getQuery('back');
                if (!empty($backUrl)) {
                    return $this->redirect($backUrl);
                }

                $ref = $this->referer(null, true);
                if (!empty($ref) && $ref !== $this->request->getRequestTarget()) {
                    return $this->redirect($ref);
                }

                return $this->redirect(['action' => 'index', '?' => ['view' => $viewMode]]);
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        // ------- Build dropdown lists for EDIT -------
        // Participant is locked to the activity's participant.
        $participants = $this->fetchTable('Accounts')->find('list', [
            'keyField'   => 'id',
            'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
        ])
            ->where(['id' => (int)$activity->participant_id, 'role' => 'participant'])
            ->toArray();

        // Goals: show all ACTIVE goals for this participant.
        // If the currently linked goal is INACTIVE, include it as well (for history) and label it.
        $activeGoals = $this->Activities->NdisGoals->find('list', [
            'keyField'   => 'id',
            'valueField' => 'title'
        ])
            ->where([
                'participant_id' => (int)$activity->participant_id,
                'is_archived' => 0,
                'status IN' => ['planned','in_progress','on_hold'],
            ])
            ->orderByAsc('title')
            ->toArray();

        $goals = $activeGoals;
        $currentGoalInactive = false;

        if (!empty($activity->goal_id) && !array_key_exists((int)$activity->goal_id, $activeGoals)) {
            $current = $this->Activities->NdisGoals->find()
                ->select(['id','title','is_archived','status'])
                ->where(['id' => (int)$activity->goal_id])
                ->first();

            if ($current) {
                $currentGoalInactive = !$this->isGoalActive($current);
                // Add the current inactive goal so it stays visible/selected
                $goals[(int)$current->id] = (string)$current->title . ' ' . __('(inactive)');
            }
        }

        $supportWorkers = $this->fetchTable('Accounts')->find('list', [
            'keyField'   => 'id',
            'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
        ])
            ->where(['role' => 'supportworker'])
            ->orderByAsc('first_name')
            ->toArray();

        $backUrl = $this->request->getQuery('back') ??
            $this->referer(['action' => 'index', '?' => ['view' => $viewMode]], true);

        $this->set(compact(
            'activity',
            'backUrl',
            'goals',
            'supportWorkers',
            'participants',
            'viewMode',
            'currentGoalInactive'
        ));
    }


    /**
     * Delete method
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activity = $this->Activities->get($id);

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        if ($role === 'supportworker') {
            if ((int)$identity->get('id') !== (int)$activity->account_id) {
                $this->Flash->error(__('You cannot delete activities that are not yours.'));
                return $this->redirect([
                    'action' => 'view',
                    $activity->id,
                    '?' => $this->request->getQueryParams()
                ]);
            }
        }

        $this->Authorization->authorize($activity, 'delete');

        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        $queryParams = $this->request->getQueryParams();
        return $this->redirect(['action' => 'index', '?' => $queryParams]);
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

        $participant = $this->fetchTable('Accounts')->find()
            ->select(['id'])
            ->where(['id' => $identity->get('id'), 'role' => 'participant'])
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
                    'goal'        => $a->ndis_goal ? ['id' => (int)$a->ndis_goal->id, 'title' => (string)$a->ndis_goal->title] : null,
                    'activity_date' => $a->activity_date ? $a->activity_date->i18nFormat("yyyy-MM-dd") : null,
                    'is_milestone'=> (int)$a->is_milestone,
                ];
            })
            ->toList();

        $this->set(compact('items'));
    }
}
