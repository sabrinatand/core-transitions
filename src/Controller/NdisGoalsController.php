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
        if ($this->request->getParam('action') === 'toggleDashboard') {
            $this->getEventManager()->off($this->FormProtection);
        }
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

        // Participant filter:
        // - if numeric ?participant_id provided, enforce view auth (non-guardian) or guardian linkage
        // - if role participant, default to self
        if (is_numeric($participantId)) {
            $pid = (int)$participantId;

            if ($role === 'guardian') {
                // Guardian can only see their linked participants
                if (!in_array($pid, $guardianIds, true)) {
                    // Force empty result safely
                    $query->where(['1 = 0']);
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
            // No explicit participant selected: limit to guardian-linked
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
                    $exp->like($concat, $like), // participant full name
                ]);
            });
        }

        // ---- Authorization scope + default ordering
        $query = $this->Authorization->applyScope($query, 'index');
        $query->orderDesc($Goals->aliasField('id'));

        return $query;
    }

    /**
     * Index (Active goals)
     */
    public function index(?int $participantId = null)
    {
        // Route param takes precedence over query param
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

        $query     = $this->buildGoalsQuery('active', $guardianIds)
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

        // Participants dropdown for filters (array of entities; matches index view)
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
     * Archived goals (same search/filters) — reuse index view so the tabs work.
     */
    public function archived(?int $participantId = null)
    {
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
        // Reuse the same view (keeps the tabs working)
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




    public function add(?int $participant_id = null)
    {
        $participant_id = $participant_id ?? $this->request->getQuery('participant_id');

        $redirectUrl = ['controller' => 'Participants', 'action' => 'index'];

        $Participants = $this->NdisGoals->Participants;
        $listQuery = $Participants->find('participants')
            ->select(['id', 'first_name', 'last_name'])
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
            $ndisGoal->participant_id = $participant_id;
            $lockedParticipant = $Participants->get($participant_id);
        }

        if ($this->request->is('post')) {
            $identity  = $this->request->getAttribute('identity');
            $accountId = (int)$identity?->get('id');

            $data = $this->request->getData();

            if (isset($data['title']) && is_array($data['title'])) {
                $data['title'] = reset($data['title']);
            }

            $pid = (int)($data['participant_id'] ?? $participant_id);
            $data['created_by_id'] = $accountId;

            // ✅ 只要新建的 goal 不是 archived，就检查 active goals 数量
            if ($pid > 0 && (int)($data['is_archived'] ?? 0) === 0) {
                $goalCount = $this->NdisGoals->find()
                    ->where([
                        'participant_id' => $pid,
                        'is_archived'    => 0,
                    ])
                    ->count();

                if ($goalCount >= 5) {
                    $this->Flash->error(__('This participant already has the maximum of 5 active goals.'));
                    return $this->redirect($redirectUrl);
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
                $this->Flash->success(__('The goal has been saved.'));
                return $this->redirect($redirectUrl);
            }

            $this->Flash->error(__('The goal could not be saved. Please, try again.'));
        }

        $backUrl = ['controller' => 'NdisGoals', 'action' => 'index'];

        $this->set(compact('ndisGoal', 'participants', 'lockedParticipant', 'redirectUrl', 'backUrl'));
    }



    /**
     * Edit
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
            $data = $this->request->getData();

            $pid = $ndisGoal->participant_id;

            // 如果编辑后的记录仍然是 active (is_archived=0)，就检查该 participant 是否已经有 5 个 active goals
            if ((int)($data['is_archived'] ?? $ndisGoal->is_archived) === 0) {
                $activeCount = $this->NdisGoals->find()
                    ->where([
                        'participant_id' => $pid,
                        'is_archived'    => 0,
                        'id !='          => $ndisGoal->id
                    ])
                    ->count();

                if ($activeCount >= 5) {
                    $this->Flash->error(__('This participant already has the maximum of 5 active goals.'));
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
                $this->Flash->success($msg);

                if ($this->request->is('ajax')) {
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
                        'message' => __('The goal could not be updated. Please, try again.'),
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
     * Delete
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post','delete']);
        $ndisGoal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($ndisGoal, 'delete');

        // HARD GUARD: only allow delete if archived
        if ((int)$ndisGoal->get('is_archived') !== 1) {
            $this->Flash->error(__('Active goals cannot be deleted. Please archive the goal first.'));
            return $this->redirect($this->referer(['action' => 'index'], true));
        }

        if ($this->NdisGoals->delete($ndisGoal)) {
            $this->Flash->success(__('The goal has been deleted.'));
        } else {
            $this->Flash->error(__('The goal could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function archive($id = null)
    {
        $this->request->allowMethod(['post','patch','put']);
        $goal = $this->NdisGoals->get($id);
        $this->Authorization->authorize($goal, 'archive');

        $goal->is_archived = 1;
        $goal->status = 'archived';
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

}
