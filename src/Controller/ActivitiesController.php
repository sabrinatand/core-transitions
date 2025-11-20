<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\FrozenDate;
use App\Service\Access\AssignmentAccess;
use Cake\Routing\Router;
use App\Model\Table\ActivitiesTable;
use Authorization\Exception\ForbiddenException;

class ActivitiesController extends AppController
{
    private const UNLOCKED_ACTIONS = ['updateStatus', 'completeCheck', 'complete', 'addShiftNote'];

    public function initialize(): void
    {
        parent::initialize();
    }

    public function beforeFilter(\Cake\Event\EventInterface $event): void
    {
        parent::beforeFilter($event);

        // Unlock AJAX-only JSON endpoints from FormProtection/Security (to avoid 403 on JSON POST)
        if ($this->components()->has('FormProtection')) {
            $this->FormProtection->setConfig('unlockedActions', self::UNLOCKED_ACTIONS);
        }
        if ($this->components()->has('Security')) {
            $this->Security->setConfig('unlockedActions', self::UNLOCKED_ACTIONS);
        }
    }

    /** Normalized role name (lowercase) */
    private function role(): string
    {
        $id   = $this->request->getAttribute('identity');
        $raw  = (string)($id?->get('role') ?? '');
        $norm = strtolower(trim($raw));
        $norm = str_replace([' ', '_'], '', $norm); // "Support Worker" / "support_worker" → "supportworker"

        $map = [
            'admin'          => 'admin',
            'administrator'  => 'admin',
            'supportworker'  => 'supportworker',
            'supportworkers' => 'supportworker',
            'sw'             => 'supportworker',
            'participant'    => 'participant',
            'guardian'       => 'guardian',
        ];
        return $map[$norm] ?? $norm;
    }


    /** Current account id (0 if unauthenticated) */
    private function accountId(): int
    {
        $id = $this->request->getAttribute('identity');
        return (int)($id?->get('id') ?? 0);
    }

    /**
     * Fallback permission: admin allowed; supportworker allowed if self is the author
     * or assigned to the participant today (via AssignmentAccess).
     */
    private function canEditActivityFallback(object $activity): bool
    {
        $role = $this->role();
        $accountId = $this->accountId();

        if ($role === 'admin') {
            return true;
        }
        if ($role === 'supportworker') {
            if ((int)($activity->account_id ?? 0) === $accountId) {
                return true;
            }
            try {
                $access = new AssignmentAccess();
                $assigned = (array)$access->assignedParticipantIdsForTodayByAccount($accountId);
                return in_array((int)$activity->participant_id, $assigned, true);
            } catch (\Throwable $e) {
                return false;
            }
        }
        return false;
    }

    private function isGoalActive(object $goal = null): bool
    {
        if (!$goal) return false;
        if ((int)($goal->is_archived ?? 0) === 1) return false;
        $st = (string)($goal->status ?? '');
        return in_array($st, ['planned','in_progress','on_hold'], true);
    }

    private function computeRange(string $mode, FrozenDate $anchorDate): array
    {
        $mode = in_array($mode, ['day','week','month'], true) ? $mode : 'month';

        if ($mode === 'day') {
            $fromDate = $anchorDate;
            $toDate   = $anchorDate;
        } elseif ($mode === 'week') {
            $dow = (int)$anchorDate->format('N');
            $fromDate = $anchorDate->subDays($dow - 1);
            $toDate   = $fromDate->addDays(6);
        } else {
            $fromDate = $anchorDate->firstOfMonth();
            $toDate   = $anchorDate->lastOfMonth();
        }

        $from = $fromDate->format('Y-m-d') . 'T00:00';
        $to   = $toDate->format('Y-m-d') . 'T23:59';
        return [$from, $to];
    }

    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role = $this->role();

        $allowed = ['participant', 'supportworker', 'guardian', 'admin'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('Only participants, support workers, guardians, or admins can view activities.'));
            return $this->redirect('/');
        }

        $Accounts    = $this->fetchTable('Accounts');
        $participant = null;
        $access      = new \App\Service\Access\AssignmentAccess();

        $stateTokenQuery = (string)($this->request->getQuery('state') ?? '');

        $readState = function(string $token): array {
            return (array)$this->getRequest()->getSession()->read("act_state.$token") ?: [];
        };
        $persistState = function(string $token, array $params): void {
            $filters = [
                'view'           => (string)($params['view'] ?? 'cards'),
                'participant_id' => (string)($params['participant_id'] ?? ''),
                'goal_id'        => (string)($params['goal_id'] ?? ''),
                'from'           => (string)($params['from'] ?? ''),
                'to'             => (string)($params['to'] ?? ''),
                'status'         => (string)($params['status'] ?? ''),
                'q'              => (string)($params['q'] ?? ''),
            ];
            $this->getRequest()->getSession()->write("act_state.$token", $filters);
        };

        $queryParams = $this->request->getQueryParams();
        if ((string)($this->request->getQuery('flash') ?? '') === 'status-updated') {
            $this->Flash->success(__('Status updated.'));
        }

        $hasExplicitFilters = false;
        foreach (['participant_id','goal_id','from','to','status','q','view'] as $k) {
            if (array_key_exists($k, $queryParams) && $queryParams[$k] !== '' && $queryParams[$k] !== null) {
                $hasExplicitFilters = true; break;
            }
        }
        if ($stateTokenQuery && !$hasExplicitFilters) {
            $saved = $readState($stateTokenQuery);
            foreach ($saved as $k => $v) {
                if (!isset($queryParams[$k]) || $queryParams[$k] === '' || $queryParams[$k] === null) {
                    $queryParams[$k] = $v;
                }
            }
        }

        $from        = $queryParams['from']         ?? null;
        $to          = $queryParams['to']           ?? null;
        $goalId      = $queryParams['goal_id']      ?? null;
        $isMilestone = $queryParams['is_milestone'] ?? null;
        $participantIdQuery = (int)($queryParams['participant_id'] ?? 0);
        $status      = trim((string)($queryParams['status'] ?? ''));
        $viewMode    = (string)($queryParams['view']   ?? 'cards');
        $qRaw        = trim((string)($queryParams['q'] ?? ''));
        $q           = $qRaw === '' ? null : $qRaw;

        $likeLower = null;
        if ($q) {
            $escaped = addcslashes(mb_strtolower($q), '%_');
            $likeLower = '%' . $escaped . '%';
        }

        $sanitizeDate = function (?string $s): ?string {
            if (!$s) return null;
            if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $s, $m)) return null;
            $y = (int)$m[1];
            if ($y < 1000 || $y > 9999) return null;
            return $s;
        };
        $from = $sanitizeDate($from);
        $to   = $sanitizeDate($to);

        $fromDate = $from ?: null;
        $toDate   = $to   ?: null;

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
                'from'    => $from,
                'to'      => $to,
                'goal_id' => $goalId,
            ])->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates']);

        } elseif ($role === 'supportworker') {
            $selfId       = (int)$identity->get('id');
            $assignedPids = (array)$access->assignedParticipantIdsForTodayByAccount($selfId);

            $query = $this->Activities->find()
                ->contain(['NdisGoals', 'Participants', 'SupportWorkers', 'ProgressUpdates'])
                ->orderByDesc('Activities.activity_date')
                ->orderByDesc('Activities.created');

            $or = [['Activities.account_id' => $selfId]];
            if (!empty($assignedPids)) {
                $or[] = ['Activities.participant_id IN' => $assignedPids];
            }
            $query->where(['OR' => $or]);

            if ($participantIdQuery > 0) {
                $isAllowed =
                    $participantIdQuery === $selfId
                    || in_array($participantIdQuery, $assignedPids, true);

                if ($isAllowed) {
                    $query->where(['Activities.participant_id' => $participantIdQuery]);
                } else {
                    $query->where(['1 = 0']);
                }
            }

            if ($goalId)  { $query->where(['Activities.goal_id' => (int)$goalId]); }
            if ($fromDate){ $query->where(['Activities.activity_date >=' => $fromDate]); }
            if ($toDate)  { $query->where(['Activities.activity_date <=' => $toDate]); }

        } elseif ($role === 'guardian') {
            $gp = $this->fetchTable('GuardiansParticipants');
            $pids = $gp->find()
                ->select(['participant_id'])
                ->where(['account_id' => (int)$identity->get('id')])
                ->enableHydration(false)
                ->all()
                ->extract('participant_id')
                ->toList();

            if (empty($pids)) {
                $query = $this->Activities->find()->where(['1 = 0']);
            } else {
                $query = $this->Activities->find('recentForGuardian', [
                    'participant_ids' => $pids,
                ]);
                if ($goalId)   { $query->where(['Activities.goal_id' => (int)$goalId]); }
                if ($fromDate) { $query->where(['Activities.activity_date >=' => $fromDate]); }
                if ($toDate)   { $query->where(['Activities.activity_date <=' => $toDate]); }
            }

        } else { // admin
            if ($participantIdQuery) {
                $participant = $Accounts->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantIdQuery, 'role' => 'participant'])
                    ->first();

                if ($participant) {
                    $query = $this->Activities->find('recentForParticipant', [
                        'participant_id' => (int)$participant->id,
                        'from'    => $from,
                        'to'      => $to,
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

                if ($goalId)  { $query->where(['Activities.goal_id' => (int)$goalId]); }
                if ($fromDate){ $query->where(['Activities.activity_date >=' => $fromDate]); }
                if ($toDate)  { $query->where(['Activities.activity_date <=' => $toDate]); }
            }
        }

        if ($isMilestone !== null && $isMilestone !== '') {
            $query->where(['Activities.is_milestone' => (int)$isMilestone]);
        }

        if ($status !== '') {
            if (in_array($role, ['participant','guardian'], true) && $status === 'on_hold') {
                // ignore on_hold for participant/guardian
            } else {
                $query->where(['Activities.status' => $status]);
            }
        }

        if (in_array($role, ['participant','guardian'], true)) {
            $query->where(['Activities.status !=' => 'on_hold']);
        }

        if ($likeLower !== null) {
            $query->leftJoinWith('Participants');
            $query->where([
                'OR' => [
                    'LOWER(Activities.title) LIKE'        => $likeLower,
                    'LOWER(Activities.description) LIKE'  => $likeLower,
                    'LOWER(Participants.first_name) LIKE' => $likeLower,
                    'LOWER(Participants.last_name) LIKE'  => $likeLower,
                ]
            ]);
        }


        $query = $this->Authorization->applyScope($query, 'index');

        $activities = $this->paginate($query, ['limit' => 20]);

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
        $currentPidForced   = 0;

        if ($role === 'admin') {
            $participantOptions = $Accounts->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->all();

        } elseif ($role === 'supportworker') {
            $assignedIds = (array)$access->assignedParticipantIdsForTodayByAccount((int)$identity->get('id'));
            $participantOptions = empty($assignedIds)
                ? $Accounts->find()->where(['id' => 0])->all()
                : $Accounts->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['role' => 'participant', 'id IN' => $assignedIds])
                    ->orderByAsc('first_name')
                    ->all();

        } elseif ($role === 'guardian') {
            $linkedIds = (array)$access->guardianParticipantIdsByAccount((int)$identity->get('id'));
            $participantOptions = empty($linkedIds)
                ? $Accounts->find()->where(['id' => 0])->all()
                : $Accounts->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['role' => 'participant', 'id IN' => $linkedIds])
                    ->orderByAsc('first_name')
                    ->all();

        } elseif ($role === 'participant') {
            $self = $Accounts->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['id' => (int)$identity->get('id'), 'role' => 'participant'])
                ->first();

            if ($self) {
                $participantOptions = new \Cake\Collection\Collection([$self]);
                if (empty($queryParams['participant_id'])) {
                    $currentPidForced = (int)$self->id;
                }
            } else {
                $participantOptions = $Accounts->find()->where(['id' => 0])->all();
            }
        }

        $goalRows = $this->Activities->NdisGoals->find()
            ->select(['id','title','participant_id','is_archived'])
            ->orderByAsc('title')
            ->all();

        $goalsByParticipant = [];
        foreach ($goalRows as $g) {
            $pid = (int)$g->participant_id;
            $goalsByParticipant[$pid][] = [
                'id'       => (int)$g->id,
                'title'    => (string)$g->title,
                'archived' => (int)$g->is_archived === 1,
            ];
        }

        $currentPid = (int)($queryParams['participant_id'] ?? 0);
        $currentGid = (int)($queryParams['goal_id'] ?? 0);

        $stateToken = $stateTokenQuery !== '' ? $stateTokenQuery : bin2hex(random_bytes(8));
        $persistState($stateToken, [
            'view'           => $viewMode,
            'participant_id' => (string)($participantIdQuery ?: ''),
            'goal_id'        => (string)($goalId ?: ''),
            'from'           => (string)($from ?: ''),
            'to'             => (string)($to   ?: ''),
            'status'         => (string)($status ?: ''),
            'q'              => (string)($qRaw   ?: ''),
        ]);

        $this->set(compact(
            'activities',
            'participant',
            'goalOptions',
            'from',
            'to',
            'goalId',
            'participantOptions',
            'viewMode',
            'isMilestone',
            'status',
            'goalsByParticipant',
            'currentPid',
            'currentGid',
            'stateToken',
            'currentPidForced'
        ));
    }


    /**
     * AJAX pre-check before completing an activity.
     * - If already completed: ok=false
     * - If previous activity for same participant/goal is not completed: ok=false
     * - Else ok=true
     * Uses fallback permission only to avoid policy mismatches.
     */
    public function completeCheck($id = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->viewBuilder()->disableAutoLayout();

        $res = $this->response->withType('application/json');

        try {
            $activity = $this->Activities->get((int)$id, ['contain' => ['Participants', 'ProgressUpdates']]);

            if (!$this->canEditActivityFallback($activity)) {
                return $res->withStatus(403)->withStringBody(json_encode(['ok' => false, 'message' => 'Forbidden']));
            }

            if ($activity->status === ActivitiesTable::STATUS_DONE) {
                return $res->withStringBody(json_encode(['ok' => false, 'message' => 'Activity is already completed.']));
            }

            // Sequence rule removed: activities can now be completed in any order.
            return $res->withStringBody(json_encode(['ok' => true]));

        } catch (\Cake\Datasource\Exception\RecordNotFoundException $e) {
            return $res->withStatus(404)->withStringBody(json_encode(['ok' => false, 'message' => 'Not found']));
        } catch (\Throwable $e) {
            return $res->withStatus(500)->withStringBody(json_encode(['ok' => false, 'message' => 'Server error']));
        }
    }

    /** Mark an activity as Completed. Supports normal redirect and AJAX JSON. */
    public function complete($id = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);
        $this->autoRender = false;

        try {
            $activity = $this->Activities->get((int)$id, ['contain' => ['Participants', 'ProgressUpdates']]);

            if (!$this->canEditActivityFallback($activity)) {
                if ($this->request->is('ajax')) {
                    return $this->response->withStatus(403)->withType('application/json')
                        ->withStringBody(json_encode(['success' => false, 'message' => 'Forbidden']));
                }
                $this->Flash->error(__('You are not authorized to complete this activity.'));
                return $this->redirect($this->referer(['action' => 'index'], true));
            }

            if ($activity->status === ActivitiesTable::STATUS_DONE) {
                $this->Flash->success('Activity is already completed.');
                if ($this->request->is('ajax')) {
                    return $this->response->withType('application/json')->withStringBody(json_encode(['success' => true]));
                }
                return $this->redirect($this->referer(['action' => 'index'], true));
            }

            // Sequence rule removed: activities can now be completed in any order.
            $activity = $this->Activities->patchEntity(
                $activity,
                ['status' => ActivitiesTable::STATUS_DONE],
                ['accessibleFields' => ['status' => true]]
            );

            if ($this->Activities->save($activity)) {
                $this->Flash->success('Activity has been marked as Completed.');
                if ($this->request->is('ajax')) {
                    return $this->response->withType('application/json')->withStringBody(json_encode(['success' => true]));
                }
                return $this->redirect($this->referer(['action' => 'index'], true));
            }

            $this->Flash->error('Failed to complete activity.');
            if ($this->request->is('ajax')) {
                return $this->response->withType('application/json')->withStringBody(json_encode(['success' => false]));
            }
            return $this->redirect($this->referer(['action' => 'index'], true));
        } catch (\Cake\Datasource\Exception\RecordNotFoundException $e) {
            if ($this->request->is('ajax')) {
                return $this->response->withStatus(404)->withType('application/json')->withStringBody(json_encode(['success' => false]));
            }
            $this->Flash->error('Activity not found.');
            return $this->redirect(['action' => 'index']);
        } catch (\Throwable $e) {
            if ($this->request->is('ajax')) {
                return $this->response->withStatus(500)->withType('application/json')->withStringBody(json_encode(['success' => false]));
            }
            $this->Flash->error('Unexpected error.');
            return $this->redirect(['action' => 'index']);
        }
    }

    public function updateStatus($id = null)
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->viewBuilder()->disableAutoLayout();

        $res = $this->response->withType('application/json');

        try {
            $identity = $this->request->getAttribute('identity');
            if (!$identity) {
                return $res->withStatus(401)
                    ->withStringBody(json_encode(['success' => false, 'message' => 'Unauthenticated']));
            }

            $payload = (array)$this->getRequest()->getData();
            $newStatus = (string)($payload['status'] ?? '');
            $allowed   = [ActivitiesTable::STATUS_SCHEDULED, ActivitiesTable::STATUS_DONE];

            if (!$id || !in_array($newStatus, $allowed, true)) {
                return $res->withStatus(400)
                    ->withStringBody(json_encode(['success' => false, 'message' => 'Invalid request.']));
            }

            $activity = $this->Activities->get((int)$id, contain: ['Participants']);

            try {
                $this->Authorization->authorize($activity, 'edit');
            } catch (ForbiddenException $fe) {
                if (!$this->canEditActivityFallback($activity)) {
                    return $res->withStatus(403)->withStringBody(json_encode(['success' => false, 'message' => 'Forbidden']));
                }
            }

            $activity->set('status', $newStatus);
            if (!$this->Activities->save($activity)) {
                return $res->withStatus(422)->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Validation failed.',
                    'errors'  => $activity->getErrors(),
                ]));
            }

            return $res->withStringBody(json_encode(['success' => true, 'message' => 'Status updated.']));

        } catch (\Cake\Datasource\Exception\RecordNotFoundException $e) {
            return $res->withStatus(404)
                ->withStringBody(json_encode(['success' => false, 'message' => 'Activity not found']));
        } catch (\Cake\ORM\Exception\PersistenceFailedException $e) {
            $entity = $e->getEntity();
            return $res->withStatus(422)->withStringBody(json_encode([
                'success' => false,
                'message' => 'Save failed.',
                'errors'  => $entity?->getErrors() ?? null,
            ]));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error('updateStatus error: '.$e->getMessage());
            return $res->withStatus(500)
                ->withStringBody(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }

    public function view($id = null)
    {
        $activity = $this->Activities->get($id, contain: [
            'NdisGoals',
            'Accounts',
            'Participants',
            'SupportWorkers',
            'ProgressUpdates' => ['Accounts']
        ]);
        $this->Authorization->authorize($activity, 'view');

        $queryParams = $this->request->getQueryParams();
        $backUrl = !empty($queryParams)
            ? ['action' => 'index', '?' => $queryParams]
            : $this->referer(['action' => 'index'], true);

        $this->set(compact('activity', 'backUrl'));
    }

    public function add()
    {
        $activity  = $this->Activities->newEmptyEntity();
        $identity  = $this->request->getAttribute('identity');
        $role      = $this->role();
        $accountId = (int)($identity?->get('id') ?? 0);

        $goalIdQuery        = (int)($this->request->getQuery('goal_id') ?? 0);
        $participantIdQuery = (int)($this->request->getQuery('participant_id') ?? 0);
        $viewMode           = (string)($this->request->getQuery('view') ?? 'cards');

        $contextGoal = null;
        $contextParticipant = null;

        $modal = ((int)$this->request->getQuery('modal') === 1);
        if ($this->request->is('get') && !$modal) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to add is disabled.');
        }
        if ($this->request->is('post') && !$this->request->is('ajax') && !$modal) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to add is disabled.');
        }

        $isAjaxPost = $this->request->is('post') && $this->request->is('ajax');
        if ($isAjaxPost) {
            $this->autoRender = false;
            $this->viewBuilder()->disableAutoLayout();
            $this->response = $this->response
                ->withType('json')
                ->withHeader('X-Content-Type-Options', 'nosniff');
        }

        if ($goalIdQuery) {
            $contextGoal = $this->Activities->NdisGoals->find()
                ->where(['NdisGoals.id' => $goalIdQuery])
                ->contain(['Participants'])
                ->first();

            if ($contextGoal && !$this->isGoalActive($contextGoal)) {
                if ($isAjaxPost) {
                    return $this->response->withStatus(422)->withStringBody(json_encode([
                        'success' => false,
                        'message' => __('You cannot add activities to an inactive goal.'),
                        'errors'  => ['goal_id' => [__('You cannot add activities to an inactive goal.')]],
                    ]));
                }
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

        if ($role === 'supportworker') {
            $activity->account_id = $accountId;
        }

        if ($this->request->is('get')) {
            $activity->status       = $activity->status ?? ActivitiesTable::STATUS_SCHEDULED;
            $activity->is_milestone = 0;
        }

        $fallbackIndex = Router::url(
            ['controller' => 'Activities', 'action' => 'index', '?' => ['view' => $viewMode]],
            true
        );

        $backUrl = (string)(
            $this->request->getQuery('back')
            ?? $this->getRequest()->referer(true)
            ?? $fallbackIndex
        );

        $rawRedirect = (string)($this->request->getQuery('redirect') ?? $backUrl);

        $this->Authorization->authorize($activity, 'add');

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

            $activity->is_milestone = (int)!!($activity->is_milestone ?? 0);

            if (!empty($activity->goal_id)) {
                $goal = $this->Activities->NdisGoals->find()
                    ->select(['id', 'participant_id', 'is_archived', 'status'])
                    ->where(['id' => (int)$activity->goal_id])
                    ->first();

                if (!$goal || !$this->isGoalActive($goal)) {
                    if ($isAjaxPost) {
                        return $this->response->withStatus(422)->withStringBody(json_encode([
                            'success' => false,
                            'message' => __('The selected goal is inactive. Please choose an active goal.'),
                            'errors'  => ['goal_id' => [__('The selected goal is inactive. Please choose an active goal.')]],
                        ]));
                    }
                    $this->Flash->error(__('The selected goal is inactive. Please choose an active goal.'));
                    return $this->redirect($this->request->getRequestTarget());
                }

                if (!empty($activity->participant_id) && (int)$activity->participant_id !== (int)$goal->participant_id) {
                    if ($isAjaxPost) {
                        return $this->response->withStatus(422)->withStringBody(json_encode([
                            'success' => false,
                            'message' => __('The selected goal does not belong to the chosen participant.'),
                            'errors'  => ['goal_id' => [__('The selected goal does not belong to the chosen participant.')]],
                        ]));
                    }
                    $this->Flash->error(__('The selected goal does not belong to the chosen participant.'));
                    return $this->redirect($this->request->getRequestTarget());
                }
            }

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                $target = $rawRedirect ?: $fallbackIndex;

                if ($isAjaxPost) {
                    return $this->response->withStringBody(json_encode([
                        'success'  => true,
                        'created'  => true,
                        'id'       => (int)$activity->id,
                        'redirect' => $target,
                    ]));
                }

                if (!preg_match('#^https?://#i', $target)) {
                    $host = $this->request->getSchemeAndHttpHost();
                    $target = $host . (str_starts_with($target, '/') ? '' : '/') . $target;
                }
                return $this->response->withLocation($target);
            }

            if ($isAjaxPost) {
                return $this->response->withStatus(422)->withStringBody(json_encode([
                    'success' => false,
                    'message' => __('The activity could not be saved. Please, try again.'),
                    'errors'  => $activity->getErrors(),
                ]));
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        if ($role === 'supportworker') {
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

            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title',
            ])
                ->where([
                    'participant_id IN' => array_keys($participants) ?: [0],
                    'is_archived'       => 0,
                    'status IN'         => ['planned', 'in_progress', 'on_hold'],
                ])
                ->orderByAsc('title')
                ->toArray();

            $supportWorkers = [
                $accountId => trim(($identity->get('first_name') ?? '') . ' ' . ($identity->get('last_name') ?? '')),
            ];
        } else {
            $participants = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
            ])
                ->where(['role' => 'participant'])
                ->orderByAsc('first_name')
                ->toArray();

            $goals = $this->Activities->NdisGoals->find('list', [
                'keyField'   => 'id',
                'valueField' => 'title',
            ])
                ->where([
                    'is_archived' => 0,
                    'status IN'   => ['planned', 'in_progress', 'on_hold'],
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

        if (($contextGoal || $contextParticipant) && $role !== 'supportworker') {
            $pidToRestrict = $contextGoal
                ? (int)$contextGoal->participant_id
                : (int)$contextParticipant->id;

            $PSW = $this->fetchTable('ParticipantSupportWorkers');
            $assignedSwIds = $PSW->find()
                ->select(['account_id'])
                ->where(['participant_id' => $pidToRestrict])
                ->enableHydration(false)
                ->all()
                ->extract('account_id')
                ->toList();

            if (!empty($assignedSwIds)) {
                $supportWorkers = $this->fetchTable('Accounts')->find('list', [
                    'keyField'   => 'id',
                    'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
                ])
                    ->where([
                        'Accounts.role'  => 'supportworker',
                        'Accounts.id IN' => $assignedSwIds,
                    ])
                    ->orderByAsc('first_name')
                    ->toArray();
            } else {
                $supportWorkers = [];
            }
        }

        $swParticipantsMap = [];
        try {
            $PSW  = $this->fetchTable('ParticipantSupportWorkers');
            $rows = $PSW->find()->select(['participant_id', 'account_id'])->all();

            $lockedPid = $contextGoal
                ? (int)$contextGoal->participant_id
                : ($contextParticipant ? (int)$contextParticipant->id : 0);

            foreach ($rows as $r) {
                $swId = (int)$r->account_id;
                $pid  = (int)$r->participant_id;
                if (!$lockedPid && !array_key_exists($pid, $participants)) continue;
                $swParticipantsMap[$swId] ??= [];
                $swParticipantsMap[$swId][] = $pid;
            }
        } catch (\Throwable $e) {
            $swParticipantsMap = [];
        }

        $participantGoalsMap = [];
        $goalRows = $this->Activities->NdisGoals->find()
            ->select(['id', 'participant_id'])
            ->where([
                'is_archived' => 0,
                'status IN'   => ['planned', 'in_progress', 'on_hold'],
            ])
            ->all();
        foreach ($goalRows as $g) {
            $pid = (int)$g->participant_id;
            $gid = (int)$g->id;
            if (!array_key_exists($gid, $goals)) continue;
            $participantGoalsMap[$pid] ??= [];
            $participantGoalsMap[$pid][] = $gid;
        }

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

        if ((int)$this->request->getQuery('modal') === 1) {
            $this->viewBuilder()->setLayout('ajax');

            $tz = new \DateTimeZone('Australia/Melbourne');
            $maxDate = \Cake\I18n\FrozenDate::today($tz)->addYears(100)->format('Y-m-d');

            $this->set(compact('maxDate'));
            return $this->render('/element/add_activity_modal');
        }

        throw new \Cake\Http\Exception\InternalErrorException('Direct access to add is disabled.');
    }

    private function sanitizeBackUrl(?string $back): ?string
    {
        $back = trim((string)$back);
        if ($back === '') return null;
        if (!preg_match('~^/[^/].*~', $back)) {
            return null;
        }
        if (preg_match('~^/activities/add(?:\?|$)~i', $back)) {
            return null;
        }
        return $back;
    }

    private function resolveBackAfterSave($contextGoal, $contextParticipant, string $viewMode): array|string
    {
        $rawBack = (string)($this->request->getData('back')
            ?? $this->request->getQuery('back')
            ?? $this->request->referer(true)
            ?? '');

        if (preg_match('~^https?://~i', $rawBack)) {
            return $rawBack;
        }

        $back = $this->sanitizeBackUrl($rawBack);
        if ($back) {
            $base = (string)($this->request->getAttribute('base') ?? '');
            if ($base !== '' && str_starts_with($back, $base)) {
                $back = substr($back, strlen($base));
                if ($back === '' || $back[0] !== '/') {
                    $back = '/' . ltrim($back, '/');
                }
            }
            return $back;
        }

        if ($contextGoal) {
            return [
                'controller' => 'Participants',
                'action'     => 'index',
                '#'          => 'pv/' . (int)$contextGoal->participant_id . '/goals',
            ];
        }
        if ($contextParticipant) {
            return [
                'controller' => 'Participants',
                'action'     => 'index',
                '#'          => 'pv/' . (int)$contextParticipant->id . '/goals',
            ];
        }

        return ['controller' => 'Activities', 'action' => 'index'];
    }

    public function edit($id = null)
    {
        $activity  = $this->Activities->get($id, contain: ['SupportWorkers']);
        $identity  = $this->request->getAttribute('identity');
        $role      = $this->role();
        $accountId = (int)($identity?->get('id') ?? 0);

        $this->Authorization->authorize($activity, 'edit');

        $isAjax = $this->request->is(['patch','post','put']) && $this->request->is('ajax');

        if ($this->request->is('get') && (int)$this->request->getQuery('modal') !== 1) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to edit is disabled.');
        }
        if ($this->request->is(['patch','post','put'])
            && !$this->request->is('ajax')
            && (int)$this->request->getQuery('modal') !== 1) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to edit is disabled.');
        }

        if ($isAjax) {
            $this->autoRender = false;
            $this->viewBuilder()->disableAutoLayout();
            $this->response = $this->response
                ->withType('json')
                ->withHeader('X-Content-Type-Options', 'nosniff');
        }

        $originalParticipantId = (int)$activity->participant_id;
        $originalAccountId     = (int)$activity->account_id;
        $originalGoalId        = (int)$activity->goal_id;

        $participants = $this->fetchTable('Accounts')->find('list', [
            'keyField'   => 'id',
            'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''))
        ])->where([
            'id'   => (int)$activity->participant_id,
            'role' => 'participant'
        ])->toArray();

        $activeGoals = $this->Activities->NdisGoals->find('list', [
            'keyField'   => 'id',
            'valueField' => 'title'
        ])->where([
            'participant_id' => (int)$activity->participant_id,
            'is_archived'    => 0,
            'status IN'      => ['planned','in_progress','on_hold'],
        ])->orderByAsc('title')->toArray();

        $goals = $activeGoals;
        $currentGoalInactive = false;
        if (!empty($activity->goal_id) && !array_key_exists((int)$activity->goal_id, $activeGoals)) {
            $current = $this->Activities->NdisGoals->find()
                ->select(['id','title','is_archived','status'])
                ->where(['id' => (int)$activity->goal_id])
                ->first();
            if ($current) {
                $currentGoalInactive = !($current->is_archived == 0 && in_array($current->status, ['planned','in_progress','on_hold'], true));
                $goals[(int)$current->id] = (string)$current->title . ' ' . __('(inactive)');
            }
        }

        $PSW = $this->fetchTable('ParticipantSupportWorkers');
        $swIds = $PSW->find()->select(['account_id'])
            ->where(['participant_id' => (int)$activity->participant_id])
            ->enableHydration(false)->all()->extract('account_id')->toList();

        $assignedSw = [];
        if (!empty($swIds)) {
            $assignedSw = $this->fetchTable('Accounts')->find('list', [
                'keyField'   => 'id',
                'valueField' => fn($row) => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')),
            ])->where([
                'Accounts.role'   => 'supportworker',
                'Accounts.id IN'  => $swIds,
            ])->orderByAsc('first_name')->toArray();
        }

        $tz      = new \DateTimeZone('Australia/Melbourne');
        $maxDate = \Cake\I18n\FrozenDate::today($tz)->addYears(100)->format('Y-m-d');

        if ($this->request->is(['patch','post','put'])) {
            $data = $this->request->getData();

            $allowed = [
                'title','description','location',
                'activity_date','start_time','finish_time',
                'is_milestone','status',
                'account_id',
            ];

            $activity = $this->Activities->patchEntity(
                $activity,
                $data,
                ['fields' => $allowed, 'accessibleFields' => array_fill_keys($allowed, true)]
            );

            if ($role === 'supportworker') {
                $activity->participant_id = $originalParticipantId;
                $activity->account_id     = $accountId ?: $originalAccountId;
            } else {
                if (!empty($activity->account_id) && !array_key_exists((int)$activity->account_id, $assignedSw)) {
                    $msg = __('Selected support worker is not assigned to this participant.');
                    if ($isAjax) {
                        return $this->response->withStatus(422)->withStringBody(json_encode([
                            'success' => false,
                            'message' => $msg,
                            'errors'  => ['account_id' => [$msg]],
                        ]));
                    }
                    $this->Flash->error($msg);
                    return $this->redirect($this->request->getRequestTarget());
                }
            }

            $activity->goal_id = $originalGoalId;
            $activity->setDirty('goal_id', false);

            $activity->is_milestone = (int) !!($activity->is_milestone ?? 0);

            if (!$activity->isDirty()) {
                $msg = __('No changes to save.');
                if ($isAjax) {
                    return $this->response->withStatus(422)->withStringBody(json_encode([
                        'success' => false,
                        'message' => (string)$msg,
                        'errors'  => [],
                    ]));
                }
                $this->Flash->info($msg);
                return $this->redirect($this->request->getRequestTarget());
            }

            if (!empty($activity->getErrors())) {
                if ($isAjax) {
                    return $this->response->withStatus(422)->withStringBody(json_encode([
                        'success' => false,
                        'message' => __('The activity could not be saved. Please fix the highlighted fields.'),
                        'errors'  => $activity->getErrors(),
                    ]));
                }
                $this->Flash->error(__('The activity could not be saved. Please, try again.'));
            } else {
                if ($this->Activities->save($activity)) {
                    $this->Flash->success(__('The activity has been saved.'));

                    $backUrl     = $this->request->getQuery('back');
                    $redirect    = $backUrl ?: $this->referer(['action' => 'view', $activity->id], true) ?: ['action' => 'view', $activity->id];
                    $redirectUrl = \Cake\Routing\Router::url($redirect, true);

                    if ($isAjax) {
                        return $this->response->withStringBody(json_encode([
                            'success'  => true,
                            'redirect' => $redirectUrl,
                        ]));
                    }

                    return $this->redirect($redirect);
                }

                $errorMsg = __('The activity could not be saved. Please, try again.');
                if ($isAjax) {
                    return $this->response->withStatus(422)->withStringBody(json_encode([
                        'success' => false,
                        'message' => (string)$errorMsg,
                        'errors'  => $activity->getErrors(),
                    ]));
                }
                $this->Flash->error($errorMsg);
            }
        }

        if ((int)$this->request->getQuery('modal') === 1) {
            $this->viewBuilder()->setLayout('ajax');
            $currentSupportWorkerName = trim(($activity->support_worker->first_name ?? '') . ' ' . ($activity->support_worker->last_name ?? ''));
            $isAdmin = ($role === 'admin');
            $backUrl = $this->request->getQuery('back') ?? $this->referer(['action' => 'view', $activity->id], true);
            $this->set(compact(
                'activity','goals','participants','assignedSw','currentGoalInactive',
                'currentSupportWorkerName','isAdmin','backUrl','maxDate'
            ));
            return $this->render('/element/edit_activity_modal');
        }

        throw new \Cake\Http\Exception\InternalErrorException('Direct access to edit is disabled.');
    }


    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);

        // Only need id + participant_id for redirect building
        $activity = $this->Activities->get($id, [
            'fields' => ['id', 'participant_id']
        ]);
        $this->Authorization->authorize($activity, 'delete');

        $ok = $this->Activities->delete($activity);
        $ok
            ? $this->Flash->success(__('The activity has been deleted.'))
            : $this->Flash->error(__('The activity could not be deleted. Please, try again.'));

        $req      = $this->request;
        $base     = rtrim((string)($req->getAttribute('base') ?? ''), '/');  // e.g. /team009-app_fit3048
        $redirRaw = (string)($req->getQuery('redirect')
            ?? $req->getQuery('back')
            ?? $this->referer(true)
            ?? '');

        // Build a safe “Participant modal” target like:
        //   /<base>/participants#pv/<participant_id>/goals
        $participantsIndex = \Cake\Routing\Router::url(['controller' => 'Participants', 'action' => 'index'], false);
        $pvHash            = $activity->participant_id ? ('#pv/' . (int)$activity->participant_id . '/goals') : '';
        $pvTarget          = $participantsIndex . $pvHash;

        // Never bounce back to the (now deleted) activity, or to edit routes
        $looksLikeActivity = function (string $u) {
            return (bool)\preg_match('~/(activities/(view|edit|delete))/~i', $u);
        };

        // Normalise to absolute-with-base, keeping fragments (#pv/...)
        $abs = function (?string $u) use ($base): string {
            $u = (string)($u ?? '');
            if ($u === '') return $u;
            if (\preg_match('~^https?://~i', $u)) return $u; // already absolute
            // Ensure a single leading slash
            if ($u[0] !== '/') $u = '/' . $u;
            // If it already begins with the app base, keep as-is
            if ($base !== '' && \str_starts_with($u, $base . '/')) return $u;
            // Otherwise prefix the app base (or return root if base is empty)
            return ($base !== '' ? $base : '') . $u;
        };

        // Prefer caller-provided redirect when safe, else fall back to participant modal
        $target = $redirRaw !== '' ? $redirRaw : $pvTarget;

        if ($looksLikeActivity($target)) {
            $target = $pvTarget;
        }

        // If target is exactly this delete action (or blank), also fall back
        $selfPath = \Cake\Routing\Router::url(['controller' => 'Activities', 'action' => 'delete', $id], false);
        if ($target === '' || \stripos($target, $selfPath) !== false) {
            $target = $pvTarget;
        }

        return $this->redirect($abs($target));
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
                    'id'            => (int)$a->id,
                    'title'         => (string)$a->title,
                    'description'   => (string)($a->description ?? ''),
                    'status'        => (string)$a->status,
                    'statusLabel'   => (string)($a->status_label ?? $a->status),
                    'goal'          => $a->ndis_goal ? ['id' => (int)$a->ndis_goal->id, 'title' => (string)$a->ndis_goal->title] : null,
                    'activity_date' => $a->activity_date ? $a->activity_date->i18nFormat("yyyy-MM-dd") : null,
                    'is_milestone'  => (int)$a->is_milestone,
                ];
            })
            ->toList();

        $this->set(compact('items'));
    }

    public function swFeed()
    {
        $this->request->allowMethod(['get']);
        $this->viewBuilder()->setOption('serialize', ['items']);
        $this->Authorization->skipAuthorization();

        $identity = $this->request->getAttribute('identity');
        if (!$identity) {
            $this->set('items', []);
            return;
        }

        $role = $this->role();
        $from = $this->request->getQuery('from') ?: null;
        $to   = $this->request->getQuery('to')   ?: null;

        if ($role === 'participant') {
            $rows = $this->Activities->find()
                ->contain(['Participants'])
                ->where([
                    'Activities.participant_id' => (int)$identity->get('id'),
                ])
                ->applyOptions([]);

            if ($from) $rows->where(['Activities.activity_date >=' => substr($from, 0, 10)]);
            if ($to)   $rows->where(['Activities.activity_date <=' => substr($to, 0, 10)]);

            $items = [];
            foreach ($rows->all() as $a) {
                $p = $a->participant ?? null;
                $name = trim((string)($p->first_name ?? '') . ' ' . (string)($p->last_name ?? ''));
                $items[] = [
                    'date'        => $a->activity_date ? $a->activity_date->format('Y-m-d') : null,
                    'start_time'  => $a->start_time ? (string)$a->start_time : null,
                    'finish_time' => $a->finish_time ? (string)$a->finish_time : null,
                    'participant' => $name,
                    'title'       => (string)($a->title ?? ''),
                ];
            }
            $this->set(compact('items'));
            return;
        }

        $accountId = null;
        if ($role === 'supportworker') {
            $accountId = (int)$identity->get('id');
        } elseif ($role === 'admin') {
            $accountId = (int)($this->request->getQuery('account_id') ?? 0) ?: null;
        }

        if (!$accountId) {
            $this->set('items', []);
            return;
        }

        $rows = $this->Activities->find()
            ->contain(['Participants'])
            ->where(['Activities.account_id' => (int)$accountId]);

        if ($from) $rows->where(['Activities.activity_date >=' => substr($from, 0, 10)]);
        if ($to)   $rows->where(['Activities.activity_date <=' => substr($to,  0, 10)]);

        $rows->orderByAsc('Activities.activity_date')->orderByAsc('Activities.start_time');

        $items = [];
        foreach ($rows->all() as $a) {
            $p = $a->participant ?? null;
            $name = trim((string)($p->first_name ?? '') . ' ' . (string)($p->last_name ?? ''));
            $items[] = [
                'date'        => $a->activity_date ? $a->activity_date->format('Y-m-d') : null,
                'start_time'  => $a->start_time ? (string)$a->start_time : null,
                'finish_time' => $a->finish_time ? (string)$a->finish_time : null,
                'participant' => $name,
                'title'       => (string)($a->title ?? ''),
            ];
        }

        $this->set(compact('items'));
    }

    public function listForGoal(int $goalId)
    {
        $this->request->allowMethod(['get']);

        // auth on the goal itself
        $goal = $this->Activities->NdisGoals->get($goalId, contain: ['Participants']);
        $this->Authorization->authorize($goal, 'view');

        $limit = (int)$this->request->getQuery('limit', 10);

        $baseOrder = ['Activities.activity_date' => 'DESC', 'Activities.id' => 'DESC'];

        if ($this->Activities->hasFinder('forGoalSummary')) {
            $activities = $this->Activities
                ->find('forGoalSummary', [
                    'goal_id' => $goalId,
                    'limit'   => $limit,
                ])
                ->contain([
                    'ProgressUpdates' => function ($q) {
                        return $q->select(['ProgressUpdates.id'])
                            ->orderDesc('ProgressUpdates.created');
                    }
                ])
                ->orderBy($baseOrder)
                ->limit($limit)
                ->all();
        } else {
            $activities = $this->Activities->find()
                ->where([
                    'Activities.goal_id' => $goalId,
                    'Activities.is_archived IS' => null,
                ])
                ->contain([
                    'ProgressUpdates' => function ($q) {
                        return $q->select(['ProgressUpdates.id'])
                            ->orderDesc('ProgressUpdates.created');
                    }
                ])
                ->orderBy($baseOrder)
                ->limit($limit)
                ->all();
        }

        $this->set(compact('activities'));
        $this->viewBuilder()->disableAutoLayout();

        return $this->render('list_for_goal');
    }
    /**
     * Open "Add Shift Note" as modal (GET returns HTML; POST returns JSON).
     * Permission: use the same fallback edit rule as completing an activity.
     */
    public function addShiftNote($activityId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get','post']);

        $Activities      = $this->fetchTable('Activities');
        $ProgressUpdates = $this->fetchTable('ProgressUpdates');

        $activity = $Activities->find()
            ->select([
                'Activities.id', 'Activities.title',
                'Activities.participant_id', 'Activities.account_id',
                'Activities.start_time', 'Activities.finish_time'
            ])
            ->contain([
                'Participants' => fn($q) => $q->select(['id','first_name','last_name']),
                'Accounts'     => fn($q) => $q->select(['id','first_name','last_name','email']),
            ])
            ->where(['Activities.id' => (int)$activityId])
            ->first();

        if (!$activity) {
            if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
                return $this->response->withStatus(404)->withType('application/json')
                    ->withStringBody(json_encode(['success' => false, 'message' => 'Activity not found']));
            }
            throw new \Cake\Http\Exception\NotFoundException('Activity not found');
        }

        if ($this->role() !== 'admin' && !$this->canEditActivityFallback($activity)) {
            if ($this->request->is('post') || $this->request->is('ajax') || $this->request->accepts('application/json')) {
                return $this->response->withStatus(403)->withType('application/json')
                    ->withStringBody(json_encode(['success' => false, 'message' => 'Forbidden']));
            }
            throw new \Authorization\Exception\ForbiddenException('Forbidden');
        }

        if ($this->request->is('post')) {
            $this->viewBuilder()->disableAutoLayout();
            $this->autoRender = false;

            $payload = (array)$this->request->getData();
            $data = $payload + [
                    'activity_id'    => (int)$activity->id,
                    'participant_id' => (int)$activity->participant_id,
                    'start_time'     => $activity->start_time,
                    'finish_time'    => $activity->finish_time,
                ];

            $identity = $this->request->getAttribute('identity');
            if ($identity && (!isset($data['account_id']) || !$data['account_id'])) {
                $data['account_id'] = (int)$identity->get('id');
            }

            $note = $ProgressUpdates->newEmptyEntity();
            $note = $ProgressUpdates->patchEntity($note, $data);

            if ($ProgressUpdates->save($note)) {
                return $this->response->withType('application/json')
                    ->withStringBody(json_encode(['success' => true, 'id' => (int)$note->id]));
            }

            return $this->response->withStatus(422)->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors'  => $note->getErrors()
                ]));
        }

        $progressUpdate = $ProgressUpdates->newEmptyEntity();
        $locked         = true;
        $backUrl        = (string)$this->request->getQuery('back', '');
        $participants   = [];
        $accounts       = [];
        $activities     = [];

        $openStandalone = !$this->request->is('ajax');

        if ($this->request->is('ajax')) {
            $this->viewBuilder()->setLayout('ajax');
        }

        $this->set(compact(
            'activity',
            'progressUpdate',
            'locked',
            'backUrl',
            'participants',
            'accounts',
            'activities',
            'openStandalone'
        ));

        return $this->render('/element/add_shift_note_modal');
    }
    public function viewShiftNote($activityId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);

        $activityId = (int)$activityId;
        if ($activityId <= 0) {
            throw new \Cake\Http\Exception\NotFoundException('Invalid activity id');
        }

        $pu = $this->fetchTable('ProgressUpdates')->find()
            ->select(['id','activity_id'])
            ->where(['activity_id' => $activityId])
            ->first();

        if (!$pu) {
            throw new \Cake\Http\Exception\NotFoundException('Shift note not found');
        }

        return $this->redirect([
            'controller' => 'ProgressUpdates',
            'action'     => 'view',
            (int)$pu->id,
            '?' => [
                'modal' => (int)$this->request->getQuery('modal', 1),
                'back'  => $this->request->getQuery('back')
            ]
        ]);
    }

}
