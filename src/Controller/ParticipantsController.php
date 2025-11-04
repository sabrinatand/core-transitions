<?php
declare(strict_types=1);

namespace App\Controller;

use Authorization\Exception\ForbiddenException;

/**
 * Participants Controller
 *
 * NOTE: Uses Accounts as the backing table for participants.
 */
class ParticipantsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void
     */
    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        // ── NEW: turn ?flash=... into a one-time Cake Flash, then clean the URL ──
        $flag = (string)$this->request->getQuery('flash', '');
        if ($flag !== '') {
            $map = [
                'psw-assigned' => __('Support worker assigned.'),
                'psw-removed'  => __('Support worker removed.'),
                'gp-assigned'  => __('Guardian connected.'),
                'gp-removed'   => __('Guardian removed.'),
            ];
            if (isset($map[$flag])) {
                $this->Flash->success($map[$flag]);
            }
            // If it's a normal page load, redirect to the same page without the flag
            if (!$this->request->is('ajax')) {
                $q = $this->request->getQueryParams();
                unset($q['flash']);
                return $this->redirect(['action' => 'index', '?' => $q]);
            }
            // If it's an AJAX fetch, just continue (no redirect)
        }
        // ── /NEW ──

        $A     = $this->fetchTable('Accounts');
        $Goals = $A->NdisGoals; // hasMany via participant_id

        $q          = trim((string)$this->request->getQuery('q', ''));
        $goalFilter = (string)$this->request->getQuery('goal_filter', 'all'); // all|has-goals|no-goals
        $sortOpt    = (string)$this->request->getQuery('sort', '');          // ''|newest|oldest|name_asc|name_desc

        $query = $A->find()
            ->enableAutoFields(true)
            ->where([$A->aliasField('role') => 'participant'])
            ->select([
                'goals_count' => $Goals->find()->func()->count('DISTINCT NdisGoals.id'),
            ])
            ->leftJoinWith('NdisGoals', function (\Cake\ORM\Query $q) use ($Goals) {
                return $q->where([
                    $Goals->aliasField('is_archived') => 0,
                    $Goals->aliasField('status IN')   => ['planned','in_progress','on_hold'],
                ]);
            })
            ->groupBy([$A->aliasField('id')]);

        if ($role === 'guardian') {
            $accountId = (int)$identity->get('id');
            $ids = $this->fetchTable('GuardiansParticipants')
                ->find()
                ->select(['participant_id'])
                ->where(['account_id' => $accountId])
                ->enableHydration(false)
                ->all()
                ->extract('participant_id')
                ->toList();
            $query->where([$A->aliasField('id') . ' IN' => $ids ?: [0]]);
        }

        if ($role === 'supportworker') {
            $ids = $this->assignedParticipantIds();
            $query->where([$A->aliasField('id') . ' IN' => $ids ?: [0]]);
        }

        if ($role === 'participant') {
            $query->where([$A->aliasField('id') => (int)$identity->get('id')]);
        }

        $query = $this->Authorization->applyScope($query, 'index');

        if ($q !== '') {
            $like  = '%' . addcslashes($q, '%_') . '%';
            $first = $A->aliasField('first_name');
            $last  = $A->aliasField('last_name');
            $full  = "TRIM(CONCAT(COALESCE($first, ''), ' ', COALESCE($last, '')))";

            $query->where([
                'OR' => [
                    "$first LIKE"                     => $like,
                    "$last LIKE"                      => $like,
                    "$full LIKE"                      => $like,
                    $A->aliasField('email') . ' LIKE' => $like,
                ]
            ]);
        }

        if ($goalFilter === 'has-goals') {
            $query->having(['goals_count >' => 0]);
        } elseif ($goalFilter === 'no-goals') {
            $query->having(['goals_count' => 0]);
        }

        switch ($sortOpt) {
            case 'newest':
                $query->orderDesc($A->aliasField('created'));
                break;
            case 'oldest':
                $query->orderAsc($A->aliasField('created'));
                break;
            case 'name_desc':
                $query->orderDesc($A->aliasField('last_name'))
                    ->orderDesc($A->aliasField('first_name'));
                break;
            case 'name_asc':
                $query->orderAsc($A->aliasField('last_name'))
                    ->orderAsc($A->aliasField('first_name'));
                break;
            default:
                $query->orderAsc($A->aliasField('first_name'));
        }

        $participants = $this->paginate($query);

        $guardiansQ = $A->find()
            ->select(['id','first_name','last_name','email'])
            ->where([$A->aliasField('role') => 'guardian'])
            ->orderByAsc($A->aliasField('first_name'))
            ->orderByAsc($A->aliasField('last_name'))
            ->limit(500);

        $allGuardians = [];
        foreach ($guardiansQ as $g) {
            $name = trim(($g->first_name ?? '') . ' ' . ($g->last_name ?? ''));
            $allGuardians[] = [
                'id'    => (int)$g->id,
                'label' => $name !== '' ? $name : (string)$g->email,
                'email' => (string)($g->email ?? ''),
            ];
        }

        $swQ = $A->find()
            ->select(['id','first_name','last_name','email'])
            ->where([$A->aliasField('role') => 'supportworker'])
            ->orderByAsc($A->aliasField('first_name'))
            ->orderByAsc($A->aliasField('last_name'))
            ->limit(500);

        $allSupportWorkers = [];
        foreach ($swQ as $sw) {
            $name  = trim(($sw->first_name ?? '') . ' ' . ($sw->last_name ?? ''));
            $label = $name !== '' ? $name : (string)$sw->email;
            $allSupportWorkers[] = [
                'id'    => (int)$sw->id,
                'label' => $label . ' — ' . (string)($sw->email ?? ''),
                'email' => (string)($sw->email ?? ''),
            ];
        }

        $this->set(compact('participants', 'q', 'goalFilter', 'sortOpt', 'allGuardians', 'allSupportWorkers'));
    }

    /**
     * View method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void
     */
    public function view($id = null)
    {
        $A   = $this->fetchTable('Accounts');
        $PSW = $this->fetchTable('ParticipantSupportWorkers');


        $participant = $A->find()
            ->select($A)
            ->where([
                $A->aliasField('id')   => $id,
                $A->aliasField('role') => 'participant',
            ])
            ->contain([
                'NdisGoals' => function ($q) {
                    return $q
                        ->select([
                            'NdisGoals.id',
                            'NdisGoals.participant_id',
                            'NdisGoals.title',
                            'NdisGoals.status',
                            'NdisGoals.is_archived',
                            'NdisGoals.created',
                            'NdisGoals.modified',
                            'NdisGoals.show_on_dashboard',
                        ])
                        ->where(['NdisGoals.is_archived' => false])
                        ->orderByDesc('NdisGoals.created');
                },

                'Guardians' => function ($q) {
                    return $q->select([
                        'Guardians.id',
                        'Guardians.first_name',
                        'Guardians.last_name',
                        'Guardians.email',
                    ])
                        ->orderByAsc('Guardians.first_name')
                        ->orderByAsc('Guardians.last_name');
                },

                'GuardiansParticipants' => function ($q) {
                    return $q->select([
                        'GuardiansParticipants.id',
                        'GuardiansParticipants.account_id',
                        'GuardiansParticipants.participant_id',
                        'GuardiansParticipants.relationship',
                    ]);
                },
            ])
            ->first();

        if (!$participant) {
            $this->Flash->error(__('Participant not found.'));
            return $this->redirect('/');
        }

        $this->enforceCanViewParticipantAccount($participant);

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));
        if ($role === 'guardian' && strtolower((string)$this->request->getQuery('tab')) === 'connections') {
            $params = $this->request->getQueryParams();
            $params['tab'] = 'overview';
            return $this->redirect(['action' => 'view', $participant->id, '?' => $params]);
        }

        $links = $PSW->find()
            ->select([
                'id'             => 'ParticipantSupportWorkers.id',
                'participant_id' => 'ParticipantSupportWorkers.participant_id',
                'account_id'     => 'ParticipantSupportWorkers.account_id',
                'start_date'     => 'ParticipantSupportWorkers.start_date',
                'end_date'       => 'ParticipantSupportWorkers.end_date',
                'sw_first_name'  => 'SW.first_name',
                'sw_last_name'   => 'SW.last_name',
                'sw_email'       => 'SW.email',
            ])
            ->join([
                'SW' => [
                    'table' => 'accounts',
                    'type'  => 'INNER',
                    'conditions' => [
                        'SW.id = ParticipantSupportWorkers.account_id',
                        'SW.role' => 'supportworker',
                    ]
                ],
            ])
            ->where(['ParticipantSupportWorkers.participant_id' => (int)$participant->id])
            ->orderBy(['SW.first_name' => 'ASC', 'SW.last_name' => 'ASC'])
            ->enableHydration(false)
            ->all()
            ->toList();

        $supportWorkers = [];
        foreach ($links as $r) {
            $supportWorkers[] = (object)[
                'id'         => (int)$r['account_id'],
                'first_name' => (string)($r['sw_first_name'] ?? ''),
                'last_name'  => (string)($r['sw_last_name'] ?? ''),
                'email'      => (string)($r['sw_email'] ?? ''),
            ];
        }
        $participant->set('support_workers', $supportWorkers, ['guard' => false]);
        $participant->set('participant_support_workers', $links, ['guard' => false]);


        $Activities = $this->fetchTable('Activities');
        $activitiesByGoal = [];
        $hideOnHold = in_array($role, ['participant', 'guardian'], true);

        foreach ((array)($participant->ndis_goals ?? []) as $g) {
            $gid = (int)$g->id;

            $q = $Activities->find('forGoalSummary', [
                'goal_id' => $gid,
                'limit'   => 5,
            ]);

            if ($hideOnHold) {
                $q->where(['Activities.status !=' => 'on_hold']);
            }

            // bring the shift note / progress update
            $rows = $q
                ->contain([
                    'ProgressUpdates' => function ($q) {
                        return $q->select(['id', 'activity_id']);
                    }
                ])
                ->all();

            // the view code expects $a->progress_updates and progress_updates_count,
            // but the association is hasOne progress_update — so fake the plural
            foreach ($rows as $row) {
                if (!empty($row->progress_update)) {
                    $row->set('progress_updates', [$row->progress_update], ['guard' => false]);
                    $row->set('progress_updates_count', 1, ['guard' => false]);
                } else {
                    $row->set('progress_updates', [], ['guard' => false]);
                    $row->set('progress_updates_count', 0, ['guard' => false]);
                }
            }

            $activitiesByGoal[$gid] = $rows;
        }


        $csrf = (string)($this->request->getAttribute('csrfToken') ?? '');

        $this->set(compact('participant', 'activitiesByGoal', 'csrf'));


        if ($this->request->is('ajax') || $this->request->getQuery('modal')) {
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('/element/participant_modal');
        }


    }


    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void
     */
    public function add()
    {
        // We keep your use of $this->Accounts as in ui_v2.
        $account          = $this->Accounts->newEmptyEntity();
        $fromParticipants = ($this->request->getQuery('from') === 'participants');

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            // Accept old templates that may have posted participant[...]
            unset($data['participant']); // <— from sql_change

            // Force role when coming from /participants/add
            if ($fromParticipants) {
                $data['role'] = 'participant';
            }

            $account = $this->Accounts->patchEntity($account, $data);

            if ($this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The account could not be saved. Please, try again.'));
        }

        $this->set(compact('account', 'fromParticipants'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void
     */
    public function edit(int $id)
    {
        $participant = $this->findParticipantAccountOrRedirect($id);
        if ($participant === null) return; // already flashed + redirected

        // Admin-only for edit (your business rule)
        if (!$this->isAdmin()) {
            // Throw (no args) → AuthorizationRedirectMiddleware handles redirect+flash
            throw new ForbiddenException();
        }

        if ($this->request->is(['patch', 'post', 'put'])) {
            $participant = $this->Accounts->patchEntity($participant, $this->request->getData());

            if ($this->Accounts->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));
                return $this->redirect(['action' => 'view', $participant->id]);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }

        $this->set(compact('participant'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null
     */
    public function delete(int $id)
    {
        $this->request->allowMethod(['post', 'delete']);

        $participant = $this->findParticipantAccountOrRedirect($id);
        if ($participant === null) return $this->redirect('/');

        // Admin-only for delete (your business rule)
        if (!$this->isAdmin()) {
            throw new ForbiddenException();
        }

        if ($this->Accounts->delete($participant)) {
            $this->Flash->success(__('The participant has been deleted.'));
        } else {
            $this->Flash->error(__('The participant could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    // ---------------------------------------------------------------------
    // Helpers (keep private; they don’t change your external API)
    // ---------------------------------------------------------------------

    /**
     * Row-level guard for viewing a participant *account* record.
     * Enforces:
     *  - admin → all
     *  - participant → only self
     *  - supportworker → assigned today (by account_id)
     *  - guardian → linked via GuardiansParticipants
     *
     * Throws ForbiddenException (no args) so AuthorizationRedirectMiddleware redirects to "/".
     */
    private function enforceCanViewParticipantAccount(object $participantAccount): void
    {
        $u    = $this->request->getAttribute('identity');
        $role = strtolower((string)($u?->get('role') ?? ''));

        if ($role === 'admin') return;

        $viewerId   = (int)($u?->get('id') ?? 0);
        $targetAcct = (int)($participantAccount->id ?? 0);

        if ($role === 'participant') {
            if ($viewerId === $targetAcct) return;
            throw new ForbiddenException();
        }

        if ($role === 'guardian') {
            $isGuardian = $this->fetchTable('GuardiansParticipants')->exists([
                'account_id'     => $viewerId,
                'participant_id' => $targetAcct,
            ]);
            if ($isGuardian) return;
            throw new ForbiddenException();
        }

        if ($role === 'supportworker') {
            // Actively assigned today (by viewer's account_id to participant account_id)
            /** @var \App\Service\Access\AssignmentAccess $aa */
            $aa = new \App\Service\Access\AssignmentAccess();
            if ($aa->isAssignedTodayByAccount($viewerId, $targetAcct)) return;
            throw new ForbiddenException();
        }

        // public/unknown roles → deny
        throw new ForbiddenException();
    }

    /**
     * Find a participant account (Accounts.role='participant') or flash+redirect and return null.
     */
    private function findParticipantAccountOrRedirect(int $id): ?object
    {
        $A = $this->fetchTable('Accounts');
        $row = $A->find()
            ->where([$A->aliasField('id') => $id, $A->aliasField('role') => 'participant'])
            ->first();

        if (!$row) {
            $this->Flash->error(__('Participant not found.'));
            $this->redirect('/');
            return null;
        }
        return $row;
    }

    /** Quick role helpers */
    private function isAdmin(): bool
    {
        $u = $this->request->getAttribute('identity');
        return strtolower((string)($u?->get('role') ?? '')) === 'admin';
    }
    // Example: ParticipantsController method snippet that prepares $activitiesByGoal
    private function buildActivitiesByGoal(array $goalIds): array
    {
        $Activities = $this->fetchTable('Activities');

        $out = [];
        foreach ($goalIds as $gid) {
            $rows = $Activities->find()
                ->where(['Activities.ndis_goal_id' => (int)$gid])
                ->contain([
                    // pick only id to keep it light
                    'ProgressUpdates' => function ($q) {
                        return $q->select(['id'])->limit(1);
                    }
                ])
                ->orderBy(['Activities.activity_date' => 'DESC', 'Activities.id' => 'DESC'])
                ->all()
                ->toList();

            $out[(int)$gid] = $rows;
        }
        return $out;
    }

}
