<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\Access\AssignmentAccess;
use Cake\Routing\Router;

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
//        $this->loadComponent('FormProtection');
    }

    public function beforeFilter(\Cake\Event\EventInterface $event): void
    {
        parent::beforeFilter($event);

//        if ($this->request->getParam('action') === 'toggleDashboard') {
//            $this->getEventManager()->off($this->FormProtection);
//        }

        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));
        $action   = (string)$this->request->getParam('action');

        // Guardians cannot add/edit goals
        if (in_array($action, ['add', 'edit'], true) && $role === 'guardian') {
            $this->Flash->error(__('Guardians are not allowed to modify goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }

        // Participants cannot add/edit/delete
        if (in_array($action, ['add','edit','delete'], true) && $role === 'participant') {
            $this->Flash->error(__('Participants are not allowed to modify goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }

        // Support workers cannot add/edit/delete
        if (in_array($action, ['add','edit','delete'], true) && $role === 'supportworker') {
            $this->Flash->error(__('Support workers are not allowed to modify goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }

        // Admin-only: archiving and archived listing
        if (in_array($action, ['archive','unarchive','archived'], true) && $role !== 'admin') {
            $this->Flash->error(__('Only admins can archive goals or view archived goals.'));
            $this->redirect($this->referer(['action' => 'index'], true));
            $event->stopPropagation();
            return;
        }
    }

    /**
     * 统一判断是否归档（兼容多字段）
     */
    private function isArchivedGoal($goal): bool
    {
        if (!$goal) return false;
        $byFlag   = (int)($goal->is_archived ?? 0) === 1;
        $byStatus = strtolower((string)($goal->status ?? '')) === 'archived';
        $byTs     = !empty($goal->archived_at ?? null);
        return $byFlag || $byStatus || $byTs;
    }

    /**
     * Build the base query for goals (active or archived) and apply UI search/filters.
     * Adds guardian scoping, plus participant/status/difficulty/q filters.
     *
     * @param 'active'|'archived' $scope
     * @param array<int> $guardianIds guardian-linked participant IDs (only used when role is guardian)
     * @return \Cake\ORM\Query
     */
    private function buildGoalsQuery(string $scope = 'active', array $guardianIds = [])
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $Goals        = $this->NdisGoals;
        $Participants = $Goals->Participants;

        // ---- Base finder
        $query = $Goals->find($scope)
            ->select([
                'NdisGoals.id',
                'NdisGoals.participant_id',
                'NdisGoals.title',
                'NdisGoals.description',
                'NdisGoals.status',
                'NdisGoals.difficulty',
                'NdisGoals.target_date',
                'NdisGoals.is_archived',
                'NdisGoals.show_on_dashboard',
            ])
            ->contain([
                'Participants' => fn ($q) => $q->select([
                    'Participants.id',
                    'Participants.first_name',
                    'Participants.last_name',
                    'Participants.email',
                ]),
            ]);

        // ---- Filters (participant / status / difficulty / q)
        $participantId = $this->request->getQuery('participant_id');

        // Status accepts either code or human label
        $statusRaw = (string)($this->request->getQuery('status') ?? '');
        $statusMap = [
            'not started' => 'planned',
            'planned'     => 'planned',
            'in progress' => 'in_progress',
            'in_progress' => 'in_progress',
            'on hold'     => 'on_hold',
            'on_hold'     => 'on_hold',
            'completed'   => 'completed',
        ];
        $status = $statusRaw !== '' ? strtolower($statusRaw) : '';
        $status = $statusMap[$status] ?? '';

        $difficultyRaw = (string)($this->request->getQuery('difficulty') ?? '');
        $allowedDiff   = ['easy','medium','hard'];
        $difficulty    = in_array(strtolower($difficultyRaw), $allowedDiff, true)
            ? strtolower($difficultyRaw) : '';

        // Participant filter + role scope
        if (is_numeric($participantId)) {
            $pid = (int)$participantId;

            if ($role === 'guardian') {
                if (!in_array($pid, $guardianIds, true)) {
                    $query->where(['1 = 0']); // force empty if not linked
                } else {
                    $query->where(['NdisGoals.participant_id' => $pid]);
                }
            } else {
                try {
                    $participant = $Participants->get($pid, fields: ['id']);
                    $this->Authorization->authorize($participant, 'view');
                    $query->where(['NdisGoals.participant_id' => $pid]);
                } catch (\Throwable $e) {
                    $query->where(['1 = 0']);
                }
            }
        } elseif ($role === 'participant' && $identity) {
            $query->where(['NdisGoals.participant_id' => (int)$identity->get('id')]);
        } elseif ($role === 'guardian') {
            $query->where(['NdisGoals.participant_id IN' => $guardianIds ?: [0]]);
        }

        if ($status !== '') {
            $query->where(['NdisGoals.status' => $status]);
        }
        if ($difficulty !== '') {
            $query->where(['NdisGoals.difficulty' => $difficulty]);
        }

        $q = trim((string)($this->request->getQuery('q') ?? ''));
        if ($q !== '') {
            $like   = '%' . addcslashes($q, '%_') . '%';
            $concat = $this->NdisGoals->find()->func()->concat([
                'Participants.first_name' => 'identifier',
                ' ',
                'Participants.last_name'  => 'identifier',
            ]);

            $query->where(function ($exp) use ($like, $concat) {
                return $exp->or([
                    'NdisGoals.title LIKE' => $like,
                    $exp->like($concat, $like),
                ]);
            });
        }

        // Authorization + default ordering
        $query = $this->Authorization->applyScope($query, 'index');
        $query->orderDesc($Goals->aliasField('id'));

        return $query;
    }

    /**
     * Index (Active goals)
     */
    public function index(?int $participantId = null)
    {
        if ($participantId !== null) {
            $this->request = $this->request->withQueryParams(
                ['participant_id' => $participantId] + $this->request->getQueryParams()
            );
        }

        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        // Guardian scoping
        $guardianIds = [];
        if ($role === 'guardian' && $identity) {
            $guardianIds = (new AssignmentAccess())
                ->guardianParticipantIdsByAccount((int)$identity->get('id'));
        }

        $query = $this->buildGoalsQuery('active', $guardianIds)
            ->contain([
                'Activities' => function (\Cake\ORM\Query $q) {
                    return $q->select([
                        'Activities.id',
                        'Activities.goal_id',
                        'Activities.status'
                    ]);
                }
            ]);

        $ndisGoals = $this->paginate($query, ['limit' => 20]);

        // Participants list for filters
        $participants = [];
        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;
            $listQuery = $Participants->find('participants')
                ->select(['id','first_name','last_name'])
                ->orderByAsc('first_name')
                ->orderByAsc('last_name')
                ->groupBy('id');

            if ($role === 'guardian') {
                $listQuery->where(['Participants.id IN' => $guardianIds ?: [0]]);
            } else {
                $listQuery = $this->Authorization->applyScope($listQuery, 'index');
            }

            $participants = $listQuery->all()->toList();
        }

        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $this->set(compact('ndisGoals', 'role', 'participants'));
    }

    /**
     * Archived goals — reuse index view so the tabs work.
     */
    public function archived(?int $participantId = null)
    {
        $this->Authorization->authorize($this->NdisGoals, 'archived'); // table-level check → admin only

        if ($participantId !== null) {
            $this->request = $this->request->withQueryParams(
                ['participant_id' => $participantId] + $this->request->getQueryParams()
            );
        }

        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $guardianIds = [];
        if ($role === 'guardian' && $identity) {
            $guardianIds = (new AssignmentAccess())
                ->guardianParticipantIdsByAccount((int)$identity->get('id'));
        }

        $query     = $this->buildGoalsQuery('archived', $guardianIds);
        $ndisGoals = $this->paginate($query, ['limit' => 20]);

        // Participants dropdown matching index()
        $participants = [];
        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;
            $listQuery = $Participants->find('participants')
                ->select(['id','first_name','last_name'])
                ->orderByAsc('first_name')
                ->orderByAsc('last_name')
                ->groupBy('id');

            if ($role === 'guardian') {
                $listQuery->where(['Participants.id IN' => $guardianIds ?: [0]]);
            } else {
                $listQuery = $this->Authorization->applyScope($listQuery, 'index');
            }

            $participants = $listQuery->all()->toList();
        }

        foreach ($ndisGoals as $g) {
            $g->set('can_edit', $this->Authorization->can($g, 'edit'));
        }

        $this->set(compact('ndisGoals', 'role', 'participants'));
        return $this->render('index');
    }

    /**
     * View — include Activities list (ordered)
     */
    public function view($id = null)
    {
        $ndisGoal = $this->NdisGoals->find()
            ->where(['NdisGoals.id' => $id])
            ->contain([
                'Participants',
                'Activities' => function ($q) {
                    return $q->select([
                        'id',
                        'title',
                        'status',
                        'start_time',
                        'finish_time',
                        'goal_id',
                    ])->orderByAsc('start_time');
                },
            ])
            ->firstOrFail();


        $this->Authorization->authorize($ndisGoal, 'view');

        $activities = $ndisGoal->activities ?? [];
        $totalActivities = count($activities);
        $completedActivities = count(array_filter($activities, fn($a) => $a->status === 'done'));
        $progressPercent = $totalActivities > 0
            ? round(($completedActivities / $totalActivities) * 100)
            : 0;

        $backUrl = $this->referer(['action' => 'index'], true);

        $this->set(compact(
            'ndisGoal',
            'backUrl',
            'totalActivities',
            'completedActivities',
            'progressPercent'
        ));
    }

    /**
     * Add
     */
    public function add(?int $participant_id = null)
    {
        // ===== Modal-only guard (same idea as ActivitiesController::edit) =====
        $isAjaxPost = $this->request->is('post') && $this->request->is('ajax');

        // Hard-block direct page loads. Only allow GET with ?modal=1.
        if ($this->request->is('get') && (int)$this->request->getQuery('modal') !== 1) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to add is disabled.');
        }

        $participant_id = $participant_id ?? $this->request->getQuery('participant_id');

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

        $ndisGoal = $this->NdisGoals->newEmptyEntity();
        $lockedParticipant = null;

        if ($participant_id && array_key_exists($participant_id, $participants)) {
            $ndisGoal->participant_id = (int)$participant_id;
            $lockedParticipant = $Participants->get($participant_id);
        }

        if ($this->request->is('post')) {
            $identity  = $this->request->getAttribute('identity');
            $accountId = (int)$identity?->get('id');

            $data = $this->request->getData();

            // Flatten title if it accidentally arrives as an array
            if (isset($data['title']) && is_array($data['title'])) {
                $data['title'] = reset($data['title']);
            }

            $pid = (int)($data['participant_id'] ?? $participant_id);
            $data['created_by_id'] = $accountId;

            // Enforce 5 active goals cap (ignore archived)
            if ($pid > 0 && (int)($data['is_archived'] ?? 0) === 0) {
                $activeCount = $this->NdisGoals->find()
                    ->where(['participant_id' => $pid, 'is_archived' => 0])
                    ->count();

                if ($activeCount >= 5) {
                    $msg = __('This participant already has 5 active goals. Please archive an existing goal or select a different participant.');

                    // AJAX path: return JSON (no Flash so we don’t stack on refresh)
                    if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
                        return $this->response
                            ->withType('application/json')
                            ->withStatus(422)
                            ->withStringBody(json_encode([
                                'success' => false,
                                'code'    => 'max_active_goals',
                                'field'   => 'participant_id',
                                'message' => $msg,
                                'errors'  => ['participant_id' => [$msg]],
                            ]));
                    }

                    // Non-AJAX fallback
                    $this->Flash->error($msg);
                    return $this->redirect($this->referer(['action' => 'index'], true));
                }
            }

            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $data,
                ['fields' => [
                    'participant_id','title','description','status',
                    'target_date','difficulty','created_by_id','is_archived'
                ]]
            );

            $this->Authorization->authorize($ndisGoal, 'add');

            if ($this->NdisGoals->save($ndisGoal)) {
                $msg = __('The goal has been saved.');
                $this->Flash->success($msg);

                // -----  honor redirect hint from POST->redirect or GET->redirect -----
                $redirect = (string)($this->request->getData('redirect') ?? '');
                if ($redirect === '') {
                    $redirect = (string)($this->request->getQuery('redirect') ?? '');
                }

                if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'  => true,
                            'id'       => $ndisGoal->id,
                            'message'  => $msg,
                            'redirect' => $redirect ?: $this->Url->build(['action' => 'index'], ['fullBase' => true]),
                        ]));
                }

                if ($redirect !== '') {
                    // Ensure absolute URL so Cake won't prepend base again; keep #fragment intact.
                    if (!preg_match('#^https?://#i', $redirect)) {
                        // Normalize to absolute
                        $host = $this->request->getSchemeAndHttpHost();
                        $redirect = $host . (str_starts_with($redirect, '/') ? '' : '/') . $redirect;
                    }
                    // Send raw Location header (bypass Router::url)
                    return $this->response->withLocation($redirect);
                }

                // Fallback
                return $this->redirect(['action' => 'index']);
            }

            $msg = __('The goal could not be saved. Please, try again.');
            if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(422)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'code'    => 'validation_error',
                        'message' => $msg,
                        'errors'  => $ndisGoal->getErrors(),
                    ]));
            }

            $this->Flash->error($msg);
        }

        $backUrl = ['controller' => 'NdisGoals', 'action' => 'index'];
        $this->set(compact('ndisGoal', 'participants', 'lockedParticipant', 'backUrl'));

        // Modal (AJAX) or POST render (POST could be non-AJAX after validation fails)
        if ($this->request->is('ajax') || $this->request->is('post') || $this->request->getQuery('modal')) {
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('/element/add_form');
        }

        // No full-page add – force modal-only usage
        throw new \Cake\Http\Exception\InternalErrorException('Direct access to add is disabled.');
    }

    /**
     * Edit
     * - 禁止编辑已归档目标：普通请求→Flash并跳回；AJAX/Modal→返回一段错误HTML（插入弹窗）
     */
    public function edit($id = null)
    {
        $isAjax = $this->request->is('ajax');
        $isGet  = $this->request->is('get');

        $ndisGoal = $this->NdisGoals->get($id, contain: ['Participants']);
        $this->Authorization->authorize($ndisGoal, 'edit');

        // Block editing archived goals
        if ($this->isArchivedGoal($ndisGoal)) {
            $msg = __('Archived goals cannot be edited.');
            if ($isAjax) {
                $this->viewBuilder()->disableAutoLayout();
                $html = '<div class="rf-error-summary" role="alert" style="margin:12px 0;padding:10px 12px;border:1px solid #ef4444;background:#fef2f2;border-radius:10px;">'
                    . '<span class="icon" aria-hidden="true" style="font-weight:700;margin-right:8px;">!</span>'
                    . h($msg)
                    . '</div>';
                return $this->response->withStatus(403)->withType('html')->withStringBody($html);
            }
            $this->Flash->error($msg);
            return $this->redirect(['action' => 'index']);
        }

        // No full-page edit: any non-AJAX GET should go back to index
        if ($isGet && !$isAjax) {
            return $this->redirect(['action' => 'index']);
        }

        // Participants list (if your form needs it)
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

        // Save
        if ($this->request->is(['patch','post','put'])) {
            $data = $this->request->getData();
            $pid  = $ndisGoal->participant_id;

            // Enforce 5 active goals cap (excluding this goal)
            if ((int)($data['is_archived'] ?? $ndisGoal->is_archived) === 0) {
                $activeCount = $this->NdisGoals->find()
                    ->where([
                        'participant_id' => $pid,
                        'is_archived'    => 0,
                        'id !='          => $ndisGoal->id
                    ])
                    ->count();

                if ($activeCount >= 5) {
                    $msg = __('This participant already has the maximum of 5 active goals.');
                    if ($isAjax || $this->request->accepts('application/json')) {
                        return $this->response
                            ->withType('application/json')
                            ->withStatus(422)
                            ->withStringBody(json_encode([
                                'success' => false,
                                'errors'  => ['limit' => 'max_active_goals'],
                                'message' => $msg,
                            ]));
                    }
                    $this->Flash->error($msg);
                    return $this->redirect(['action' => 'index']);
                }
            }

            $ndisGoal = $this->NdisGoals->patchEntity(
                $ndisGoal,
                $data,
                ['fields' => ['participant_id','title','description','status','target_date','difficulty','is_archived']]
            );

            if ($this->NdisGoals->save($ndisGoal)) {
                $msg = __('The goal "{0}" was updated.', (string)$ndisGoal->title);

                if ($isAjax || $this->request->accepts('application/json')) {
                    $this->Flash->success($msg);

                    // Prefer ?redirect=, else referer/index
                    $redirect = (string)(
                    $this->request->getQuery('redirect')
                        ?: $this->referer(['action' => 'index'], true)
                    );

                    try {
                        $redirect = \Cake\Routing\Router::url($redirect, true);
                    } catch (\Throwable $e) {
                        $redirect = $this->Url->build(['action' => 'index'], ['fullBase' => true]);
                    }

                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'  => true,
                            'id'       => $ndisGoal->id,
                            'message'  => $msg,
                            'redirect' => $redirect,
                        ]));
                }

                // Non-AJAX: never render edit.php — just go back
                $this->Flash->success($msg);
                return $this->redirect(['action' => 'index']);
            }

            // Validation / save error
            if ($isAjax || $this->request->accepts('application/json')) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(422)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'errors'  => $ndisGoal->getErrors(),
                        'message' => __('The goal could not be updated. Please, try again.'),
                    ]));
            }

            $this->Flash->error(__('The goal could not be updated. Please, try again.'));
            return $this->redirect(['action' => 'index']);
        }

        // Vars for the modal element
        $backUrl = $this->referer(['action' => 'index'], true);
        $this->set(compact('ndisGoal', 'participants', 'backUrl'));

        // Only AJAX renders the modal fragment
        if ($isAjax) {
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('/element/edit_form');
        }

        // Absolute fallback: never show a full-page edit
        return $this->redirect(['action' => 'index']);
    }


    /**
     * Delete
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post','delete']);

        $goal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($goal, 'delete');

        // Only allow delete if archived
        if ((int)$goal->get('is_archived') !== 1) {
            $msg = __('Active goals cannot be deleted. Please archive the goal first.');
            if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
                return $this->response->withType('application/json')
                    ->withStatus(422)
                    ->withStringBody(json_encode(['success' => false, 'message' => $msg]));
            }
            $this->Flash->error($msg);
            return $this->redirect(['action' => 'index']);
        }

        $ok  = (bool)$this->NdisGoals->delete($goal);
        $msg = $ok ? __('The goal has been deleted.')
            : __('The goal could not be deleted. Please, try again.');

        if ($this->request->is('ajax') || $this->request->accepts('application/json')) {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['success' => $ok, 'message' => $msg]));
        }

        $ok ? $this->Flash->success($msg) : $this->Flash->error($msg);

        // Read desired return target: prefer explicit ?redirect, else fall back to ?back / ?entry / Referer.
        $redirectRaw = (string)(
            $this->request->getQuery('redirect')
            ?? $this->request->getData('redirect')
            ?? $this->request->getQuery('back')
            ?? $this->request->getData('back')
            ?? $this->request->getQuery('entry')
            ?? ''
        );

        // Decode once (our view percent-encodes '#' so fragments survive).
        $decoded = $redirectRaw !== '' ? urldecode($redirectRaw) : '';

        // Normalise to absolute, accepting absolute inputs as-is.
        $normalized = '';
        if ($decoded !== '') {
            try {
                $normalized = \Cake\Routing\Router::url($decoded, true);
            } catch (\Throwable $e) {
                $normalized = '';
            }
        }

        // Same-origin guard (avoid accidental open-redirects) + avoid dead Activities view targets.
        if ($normalized !== '') {
            $app = parse_url(\Cake\Routing\Router::fullBaseUrl());
            $tgt = parse_url($normalized);
            $sameOrigin = !isset($tgt['host']) || strcasecmp($tgt['host'] ?? '', $app['host'] ?? '') === 0;

            if ($sameOrigin) {
                // Strip app base from path for reliable matching
                $base = (string)($this->request->getAttribute('base') ?? '');
                $path = (string)($tgt['path'] ?? '/');
                if ($base !== '' && str_starts_with($path, rtrim($base, '/') . '/')) {
                    $path = substr($path, strlen(rtrim($base, '/')));
                    if ($path === '' || $path[0] !== '/') $path = '/' . ltrim($path, '/');
                }
                $path = rtrim($path, '/');

                // If redirect target is an Activities view page, go to Activities index instead
                if (preg_match('~^/activities/view/\d+$~i', $path)) {
                    return $this->redirect(['controller' => 'Activities', 'action' => 'index']);
                }

                return $this->redirect($normalized);
            }
        }

        // As a last resort, use HTTP referer if present and same-origin.
        $ref = (string)($this->request->referer(true) ?? '');
        if ($ref !== '') {
            $app = parse_url(\Cake\Routing\Router::fullBaseUrl());
            $tgt = parse_url($ref);
            $sameOrigin = !isset($tgt['host']) || strcasecmp($tgt['host'] ?? '', $app['host'] ?? '') === 0;
            if ($sameOrigin) {
                return $this->redirect($ref);
            }
        }

        // Fallback: archived list (only archived goals can be deleted)
        return $this->redirect(['controller' => 'NdisGoals', 'action' => 'archived']);

        // Fallback: always go back to Archived (only archived goals can be deleted)
        return $this->redirect(['controller' => 'NdisGoals', 'action' => 'archived']);

    }

    public function archive($id = null)
    {
        $this->request->allowMethod(['post','patch','put']);
        $goal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($goal, 'archive');

        // Keep UI_V2 behavior: do not mutate status to a non-filtered value
        $goal->is_archived = 1;

        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('Goal archived.'));
        } else {
            $this->Flash->error(__('Failed to archive the goal.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }

    public function toggleDashboard($id = null)
    {
        $this->request->allowMethod(['post']);

        $goal = $this->NdisGoals->get($id);
        $data = json_decode((string)$this->request->getBody(), true);
        $checked = (bool)($data['checked'] ?? false);

        \Cake\Log\Log::debug("toggleDashboard: start, id={$id}, checked=" . ($checked ? 'true' : 'false'));

        $goal->set('show_on_dashboard', $checked);

        if ($this->NdisGoals->save($goal)) {
            \Cake\Log\Log::debug("toggleDashboard: save SUCCESS");
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['success' => true, 'checked' => $checked]));
        }

        \Cake\Log\Log::error("toggleDashboard: save FAILED");
        \Cake\Log\Log::error(print_r($goal->getErrors(), true));

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['success' => false]));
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
    // src/Controller/NdisGoalsController.php

    public function complete($id = null)
    {
        $this->request->allowMethod(['post']);

        $goal = $this->NdisGoals->get($id, [
            'contain' => ['Activities'],
        ]);

        // Already completed
        if ((string)$goal->status === 'completed') {
            $this->Flash->success(__('This goal is already completed.'));
            return $this->redirect($this->referer(['action' => 'index'], true));
        }

        // Collect activities (guard against null / non-iterable)
        $activities = is_iterable($goal->activities ?? null) ? $goal->activities : [];

        if (empty($activities)) {
            $this->Flash->error(__('This goal has no activities and cannot be completed.'));
            return $this->redirect($this->referer(['action' => 'index'], true));
        }

        // All activities must be finished: in our system "done" is the completed status.
        // Also accept a legacy "completed" just in case.
        $allCompleted = true;
        foreach ($activities as $activity) {
            $status = strtolower(trim((string)($activity->status ?? '')));
            if (!in_array($status, ['done', 'completed'], true)) {
                $allCompleted = false;
                break;
            }
        }

        if (!$allCompleted) {
            $this->Flash->error(__('Not all activities under this goal are completed.'));
            return $this->redirect($this->referer(['action' => 'index'], true));
        }

        $goal->status = 'completed';

        if ($this->NdisGoals->save($goal)) {
            $this->Flash->success(__('The goal has been marked as completed.'));
        } else {
            $this->Flash->error(__('The goal could not be completed. Please, try again.'));
        }

        return $this->redirect($this->referer(['action' => 'index'], true));
    }
    // src/Controller/NdisGoalsController.php

//    public function updateStatus($id = null)
//    {
//        // Re-use the same logic as "complete"
//        return $this->complete($id);
//    }
    public function updateStatus($id = null)
    {
        $this->request->allowMethod(['post']);

        $goal = $this->NdisGoals->get($id, [
            'contain' => ['Activities']
        ]);

        $activities = $goal->activities ?? [];
        if (empty($activities)) {
            return $this->response->withType('json')->withStringBody(json_encode([
                'success' => false,
                'message' => 'This goal has no activities.'
            ]));
        }

        foreach ($activities as $a) {
            if (!in_array(strtolower((string)$a->status), ['done', 'completed'], true)) {
                return $this->response->withType('json')->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Not all activities are completed.'
                ]));
            }
        }

        $goal->status = 'completed';
        $this->NdisGoals->save($goal);

        return $this->response->withType('json')->withStringBody(json_encode([
            'success' => true,
            'message' => 'Goal completed'
        ]));
    }

}

