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
     * Prioritises ui_v2 search & filters, with security_features guardian scoping preserved.
     *
     * @param 'active'|'archived' $scope
     * @return \Cake\ORM\Query
     */
    private function buildGoalsQuery(string $scope = 'active')
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $Goals = $this->NdisGoals;
        $Participants = $Goals->Participants;

        // Guardian linkage set (security_features)
        $guardianIds = [];
        if ($role === 'guardian' && $identity) {
            $guardianIds = (new AssignmentAccess())
                ->guardianParticipantIdsByAccount((int)$identity->get('id'));
        }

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
            ])
            ->contain([
                'Participants' => fn($q) => $q->select([
                    'Participants.id',
                    'Participants.first_name',
                    'Participants.last_name',
                    'Participants.email',
                ]),
            ]);

        // ---- Filters (participant / status / difficulty) — ui_v2
        $participantId = $this->request->getQuery('participant_id');

        // Accept status in code or human label like the participants page style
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

        // Participant filter: numeric; if participant role, default to self; guardian restriction preserved
        if (is_numeric($participantId)) {
            $pid = (int)$participantId;
            if ($role === 'guardian') {
                if (!in_array($pid, $guardianIds, true)) {
                    // not linked → empty result safely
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
            // When no specific participant selected, restrict to guardian-linked set
            $query->where(['NdisGoals.participant_id IN' => $guardianIds ?: [0]]);
        }

        if ($status !== '') {
            $query->where(['NdisGoals.status' => $status]);
        }
        if ($difficulty !== '') {
            $query->where(['NdisGoals.difficulty' => $difficulty]);
        }

        // Free-text search by title and participant full name (ui_v2)
        $q = trim((string)($this->request->getQuery('q') ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $concat = $Goals->find()->func()->concat([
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
        // If route param is provided, prefer it over ?participant_id
        if ($participantId !== null) {
            $this->request = $this->request->withQueryParams(
                ['participant_id' => $participantId] + $this->request->getQueryParams()
            );
        }

        $query = $this->buildGoalsQuery('active');
        $ndisGoals = $this->paginate($query, ['limit' => 20]);

        // Participants dropdown for filters (non-participant roles only)
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));
        $participants = [];

        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;
            $listQuery = $Participants->find('participants')
                ->select(['id','first_name','last_name'])
                ->orderByAsc('first_name')
                ->orderByAsc('last_name')
                ->groupBy('id');

            // Guardian limit in dropdown
            if ($role === 'guardian' && $identity) {
                $guardianIds = (new AssignmentAccess())
                    ->guardianParticipantIdsByAccount((int)$identity->get('id'));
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
     * Archived goals (same search/filters)
     */
    public function archived(?int $participantId = null)
    {
        if ($participantId !== null) {
            $this->request = $this->request->withQueryParams(
                ['participant_id' => $participantId] + $this->request->getQueryParams()
            );
        }

        $query = $this->buildGoalsQuery('archived');
        $ndisGoals = $this->paginate($query, ['limit' => 20]);

        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $participants = [];
        if ($role !== 'participant') {
            $Participants = $this->NdisGoals->Participants;
            $listQuery = $Participants->find('participants')
                ->select(['id','first_name','last_name'])
                ->orderByAsc('first_name')
                ->orderByAsc('last_name')
                ->groupBy('id');

            if ($role === 'guardian' && $identity) {
                $guardianIds = (new AssignmentAccess())
                    ->guardianParticipantIdsByAccount((int)$identity->get('id'));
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
        $this->render('index'); // reuse the same view with Archived tab active
    }

    /**
     * View method (keeps Activities contain + ordering from security_features)
     */
    public function view($id = null)
    {
        $ndisGoal = $this->NdisGoals->find()
            ->where(['NdisGoals.id' => $id])
            ->contain([
                'Participants',
                'Activities' => function ($q) {
                    return $q->select([
                        'id', 'title', 'status', 'start_time', 'finish_time', 'goal_id'
                    ])->orderByAsc('start_time');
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
     * Edit method (keeps ajax JSON response; adds optional X-Flash header like security_features)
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
                $msg = __('The goal "{0}" was updated.', (string)$ndisGoal->title);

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

                $this->Flash->success($msg);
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
     * Delete method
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

    /**
     * Archive / Unarchive (unchanged)
     */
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
