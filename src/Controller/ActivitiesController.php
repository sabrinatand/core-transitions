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
        $to   = $this->request->getQuery('to')   ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;
        $isMilestone = $this->request->getQuery('is_milestone') ?? null;
        $participantIdQuery = (int)($this->request->getQuery('participant_id') ?? 0);

// NEW: search term (title only)
        $qRaw = trim((string)($this->request->getQuery('q') ?? ''));
        $q    = $qRaw === '' ? null : $qRaw;
// escape % and _ so they are literal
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
        $to   = $sanitizeDt($to);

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
            ]);

        } elseif ($role === 'supportworker') {
            $query = $this->Activities->find()
                ->contain(['NdisGoals', 'Participants', 'SupportWorkers'])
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
                        'to'   => $to,
                        'goal_id' => $goalId,
                    ]);
                } else {
                    $this->Flash->info(__('Selected participant was not found.'));
                    $query = $this->Activities->find()->where(['1 = 0']);
                }
            } else {
                $query = $this->Activities->find()
                    ->contain(['NdisGoals', 'Participants', 'SupportWorkers'])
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
            $conn   = $this->Activities->getConnection();
            $driver = $conn->getDriver();
            $query->where(function ($exp) use ($driver, $like) {
                // Postgres supports ILIKE; fall back to LIKE elsewhere
                if ($driver instanceof \Cake\Database\Driver\Postgres) {
                    return $exp->ilike('Activities.title', $like);
                }
                return $exp->like('Activities.title', $like);
            });
        }

        $query = $this->Authorization->applyScope($query, 'index');
        $withPeople = [
            'NdisGoals' => fn($q) => $q->select(['id','title']),
            'Participants' => fn($q) => $q->select(['id','first_name','last_name']),
            'SupportWorkers' => fn($q) => $q->select(['id','first_name','last_name']),
        ];
        $query->contain($withPeople);

        $activities = $this->paginate($query, ['limit' => 20]);

        // Goals
        if ($participant) {
            $goalOptions = $this->Activities->NdisGoals->find()
                ->select(['id','title','participant_id'])
                ->where(['participant_id' => (int)$participant->id])
                ->orderByAsc('title')
                ->all();
        } else {
            $goalOptions = $this->Activities->NdisGoals->find()
                ->select(['id','title','participant_id'])
                ->orderByAsc('title')
                ->all();
        }

        $participantOptions = null;
        if ($role !== 'participant') {
            $participantOptions = $Accounts->find()
                ->select(['id','first_name','last_name'])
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

        if ($goalIdQuery) {
            $contextGoal = $this->Activities->NdisGoals->find()
                ->where(['NdisGoals.id' => $goalIdQuery])
                ->first();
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

        if ($role === 'supportworker') {
            $activity->account_id = $accountId;
        }

        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($contextGoal) {
                $activity->goal_id        = (int)$contextGoal->id;
                $activity->participant_id = (int)$contextGoal->participant_id;
            } elseif ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }

            if ($role === 'supportworker') {
                $activity->account_id = $accountId;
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

        if ($role === 'supportworker') {
            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->matching('ParticipantSupportWorkers', function ($q) use ($accountId) {
                    return $q->where(['ParticipantSupportWorkers.account_id' => $accountId]);
                })
                ->where(['Accounts.role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();

            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title'
            ])
                ->where(['participant_id IN' => array_keys($participants)])
                ->orderByAsc('title')
                ->toArray();

            $supportWorkers = [
                $accountId => trim(($identity->get('first_name') ?? '') . ' ' . ($identity->get('last_name') ?? ''))
            ];
        } else {
            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();

            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title'
            ])
                ->orderByAsc('title')
                ->toArray();

            $supportWorkers = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->where(['role' => 'supportworker'])
                ->orderByAsc('first_name')
                ->toArray();
        }

        $backUrl = $this->request->getQuery('back') ??
            $this->referer(['action' => 'index', '?' => ['view' => $viewMode]], true);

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
            'viewMode'
        ));
    }
    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []);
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

        if ($activity->goal_id) {
            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title'
            ])
                ->where(['id' => (int)$activity->goal_id])
                ->orderByAsc('title')
                ->toArray();

            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->where(['id' => (int)$activity->participant_id, 'role' => 'participant'])
                ->toArray();

        } elseif ($activity->participant_id) {
            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title'
            ])
                ->where(['participant_id' => (int)$activity->participant_id])
                ->orderByAsc('title')
                ->toArray();

            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->where(['id' => (int)$activity->participant_id, 'role' => 'participant'])
                ->toArray();

        } else {
            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title'
            ])
                ->orderByAsc('title')
                ->toArray();

            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
            ])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();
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

        $this->set(compact('activity', 'backUrl','goals', 'supportWorkers', 'participants', 'viewMode'));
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
