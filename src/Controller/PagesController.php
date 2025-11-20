<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\Access\AssignmentAccess;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\FrozenDate;
use Cake\I18n\FrozenTime;
use Cake\View\Exception\MissingTemplateException;

class PagesController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->addUnauthenticatedActions(['display', 'home']);
        if (method_exists($this->Authorization, 'skipAuthorization')) {
            $this->Authorization->skipAuthorization();
        }
    }

    public function display(string ...$path): ?Response
    {
        if (!$path) {
            return $this->redirect('/');
        }
        if (in_array('..', $path, true) || in_array('.', $path, true)) {
            throw new ForbiddenException();
        }

        $page = $path[0] ?? null;
        $subpage = $path[1] ?? null;
        $this->set(compact('page', 'subpage'));

        // ============ Admin Dashboard ============
        // ============ Admin Dashboard ============
        if ($page === 'home_admins') {
            $result = $this->Authentication->getResult();
            if (!$result || !$result->isValid()) {
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }

            $Accounts   = $this->fetchTable('Accounts');
            $NdisGoals  = $this->fetchTable('NdisGoals');
            $Activities = $this->fetchTable('Activities');

            // KPI counts
            $participantsActive    = $Accounts->find()->where(['role' => 'participant',   'is_active' => 1])->count();
            $supportWorkersActive  = $Accounts->find()->where(['role' => 'supportworker', 'is_active' => 1])->count();

            // Screenshot semantics: “Total Users” = Participants + Guardians + Support Workers
            $totalUsers = $Accounts->find()->where(['role IN' => ['participant','guardian','supportworker']])->count();

            // “Goals Tracked” = all non-archived / active-status goals
            $goalsTracked = $NdisGoals->find()
                ->where(['status IN' => ['planned','in_progress','on_hold','completed']])
                ->count();

            // “Total Activities” (exclude on_hold to mirror “tracked/active” vibe in UI)
            $totalActivities = $Activities->find()->where(['status !=' => 'on_hold'])->count();

            // Simple “Participant Progress Overview” bars (top 4 participants by name)
            $topParticipants = $Accounts->find()
                ->select(['id','first_name','last_name'])
                ->where(['role' => 'participant'])
                ->orderBy(['first_name' => 'ASC','last_name' => 'ASC'])
                ->limit(4)
                ->all();

            $chartBars = [];
            foreach ($topParticipants as $p) {
                $total = $Activities->find()->where(['participant_id' => $p->id, 'status !=' => 'on_hold'])->count();
                $done  = $Activities->find()->where(['participant_id' => $p->id, 'status IN' => ['done','completed']])->count();
                $pct   = $total > 0 ? (int)round($done * 100 / $total) : 0;
                $label = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: ('Participant ' . (int)$p->id);
                $chartBars[] = ['label' => $label, 'pct' => max(0, min(100, $pct))];
            }

            $admin = $Accounts->find()
                ->where(['id' => $this->Authentication->getIdentity()->get('id')])
                ->first();

            $this->set(compact(
                'admin',
                'participantsActive',
                'supportWorkersActive',
                'totalUsers',
                'goalsTracked',
                'totalActivities',
                'chartBars'
            ));

            $this->viewBuilder()->setTemplatePath('Pages')->setTemplate('home_admins');
            return $this->render();
        }


        // ============ Participant Dashboard ============
        if ($page === 'home_participants') {
            $result = $this->Authentication->getResult();
            if (!$result || !$result->isValid()) {
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }

            $identity  = $this->Authentication->getIdentity();
            $accountId = (int)$identity->get('id');

            $Accounts = $this->fetchTable('Accounts');

            $participant = $Accounts->find()
                ->select(['Accounts.id', 'Accounts.first_name', 'Accounts.last_name'])
                ->where([
                    'Accounts.id'        => $accountId,
                    'Accounts.role'      => 'participant',
                    'Accounts.is_active' => 1,
                ])
                ->first();

            if (!$participant) {
                $this->Flash->error(__('No participant account found or account is inactive.'));
                return $this->redirect('/');
            }

            $NdisGoals = $this->fetchTable('NdisGoals');
            $goals = $NdisGoals->find()
                ->select([
                    'NdisGoals.id', 'NdisGoals.title', 'NdisGoals.description',
                    'NdisGoals.status', 'NdisGoals.target_date', 'NdisGoals.difficulty',
                    'NdisGoals.is_archived', 'NdisGoals.show_on_dashboard',
                ])
                ->where([
                    'NdisGoals.participant_id'    => $participant->id,
                    'NdisGoals.is_archived'       => 0, // only non-archived goals
                    'NdisGoals.status IN'         => ['planned', 'in_progress', 'on_hold', 'completed'],
                    'NdisGoals.show_on_dashboard' => true,
                ])
                ->orderBy([
                    'NdisGoals.created' => 'ASC',
                    'NdisGoals.id'      => 'ASC',
                ])
                ->limit(5)
                ->all();

            $Activities = $this->fetchTable('Activities');

            foreach ($goals as $g) {
                $total = $Activities->find()
                    ->where(['goal_id' => $g->id, 'is_milestone' => 1])
                    ->count();

                $done = $Activities->find()
                    ->where([
                        'goal_id'      => $g->id,
                        'is_milestone' => 1,
                        'status'       => 'done',
                    ])
                    ->count();

                $g->set('total_milestones', $total);
                $g->set('completed_milestones', $done);
            }


            $goalIds = [];
            foreach ($goals as $gg) {
                $goalIds[] = (int)$gg->id;
            }

            if (!empty($goalIds)) {
                $rows = $Activities->find()
                    ->select([
                        'id', 'goal_id', 'title',
                        'is_milestone', 'status',
                        'activity_date', 'start_time', 'created',
                    ])
                    ->where([
                        'goal_id IN' => $goalIds,
                        'status !='  => 'on_hold',
                    ])
                    ->orderBy([
                        'goal_id'               => 'ASC',
                        'activity_date IS NULL' => 'ASC',
                        'activity_date'         => 'ASC',
                        'start_time IS NULL'    => 'ASC',
                        'start_time'            => 'ASC',
                        'created'               => 'ASC',
                        'id'                    => 'ASC',
                    ])
                    ->enableHydration(false)
                    ->all()
                    ->toList();

                $byGoal = [];
                foreach ($rows as $r) {
                    $byGoal[(int)$r['goal_id']][] = [
                        'id'           => (int)$r['id'],
                        'title'        => (string)($r['title'] ?? ''),
                        'is_milestone' => (int)($r['is_milestone'] ?? 0) === 1,
                        'status'       => (string)($r['status'] ?? 'scheduled'),
                    ];
                }

                foreach ($goals as $g) {
                    $nodes = $byGoal[(int)$g->id] ?? [];

                    // Totals based on visible (non-on_hold) activities
                    $totalActs = count($nodes);
                    $doneActs  = 0;
                    foreach ($nodes as $n) {
                        if (in_array(strtolower($n['status']), ['done', 'completed'], true)) {
                            $doneActs++;
                        }
                    }

                    $g->set('timeline_nodes', $nodes);
                    $g->set('total_activities', $totalActs);
                    $g->set('completed_activities', $doneActs);
                }
            } else {
                foreach ($goals as $g) {
                    $g->set('timeline_nodes', []);
                    $g->set('total_activities', 0);
                    $g->set('completed_activities', 0);
                }
            }

            // Upcoming activities
            $A       = $Activities->getAlias(); // 'Activities'
            $today   = FrozenDate::today();
            $nowTime = FrozenTime::now()->format('H:i:s');

            $activities = $Activities->find()
                ->where([
                    $A . '.participant_id' => $participant->id,
                    $A . '.status !='      => 'on_hold',

                    // NEW (recommended): only show truly "upcoming" states
                    $A . '.status IN'      => ['scheduled', 'in_progress'],
                ])
                ->where([
                    'OR' => [
                        // NEW: include undated activities, but keep them after dated ones via ordering
                        [$A . '.activity_date IS' => null],

                        // existing upcoming logic
                        [$A . '.activity_date >' => $today],
                        [
                            $A . '.activity_date' => $today,
                            $A . '.start_time >=' => $nowTime,
                        ],
                        [
                            $A . '.activity_date' => $today,
                            $A . '.start_time IS' => null,
                        ],
                    ],
                ])
                ->contain([
                    'NdisGoals' => fn($q) => $q->select(['id', 'title']),
                ])
                ->orderBy([
                    // NEW: force dated first (NULLs last)
                    $A . '.activity_date IS NULL' => 'ASC',
                    $A . '.activity_date'         => 'ASC',

                    // keep your time + stability ordering
                    $A . '.start_time IS NULL'    => 'ASC',
                    $A . '.start_time'            => 'ASC',
                    $A . '.created'               => 'ASC',
                    $A . '.id'                    => 'ASC', // tiny tie-breaker
                ])
                ->limit(5)
                ->all();

            // Support team
            $PSW = $this->fetchTable('ParticipantSupportWorkers');

            $swIdRows = $PSW->find()
                ->select(['account_id'])
                ->where(['participant_id' => $participant->id])
                ->andWhere(['start_date <=' => $today])
                ->andWhere([
                    'OR' => [
                        ['end_date IS' => null],
                        ['end_date >=' => $today],
                    ],
                ])
                ->distinct()
                ->enableHydration(false)
                ->all();

            $swIds = [];
            foreach ($swIdRows as $r) {
                if (!empty($r['account_id'])) {
                    $swIds[] = (int)$r['account_id'];
                }
            }

            $supportTeam = [];
            if (!empty($swIds)) {
                $supportTeam = $Accounts->find()
                    ->select(['id', 'first_name', 'last_name', 'email'])
                    ->where([
                        'id IN'      => $swIds,
                        'role'       => 'supportworker',
                        'is_active'  => 1,
                    ])
                    ->orderBy([
                        'first_name' => 'ASC',
                        'last_name'  => 'ASC',
                    ])
                    ->all()
                    ->toList();
            }
            // ---- Latest News & Events for participant dashboard ----
            $NewsEvents = $this->fetchTable('NewsEvents');

            $newsEvents = $NewsEvents->find()
                ->select(['id','title','slug','kind','created','image_path','image_alt','body'])
                ->order(['created' => 'DESC'])
                ->limit(4)
                ->all();

            $this->set(compact('participant', 'goals', 'activities', 'supportTeam', 'newsEvents'));
            return $this->render('home_participants');
        }


        // ============ Support worker dashboard ============
        if ($page === 'home_support_workers') {
            $identity = $this->request->getAttribute('identity');
            $swId     = (int)$identity->get('id');

            $Accounts = $this->fetchTable('Accounts');

            $supportWorker = $Accounts->find()
                ->where(['Accounts.id' => $swId, 'Accounts.role' => 'supportworker'])
                ->first();

            $access = new AssignmentAccess();
            $pids   = $access->assignedParticipantIdsForTodayByAccount($swId);

            $assignedParticipants = [];
            if (!empty($pids)) {
                $assignedParticipants = $Accounts->find()
                    ->where([
                        'Accounts.id IN' => $pids,
                        'Accounts.role'  => 'participant',
                    ])
                    ->orderByAsc('Accounts.first_name')
                    ->orderByAsc('Accounts.last_name')
                    ->all()
                    ->toList();
            }
            $NewsEvents = $this->fetchTable('NewsEvents');
            $newsEvents = $NewsEvents->find()
                ->select(['id','title','slug','kind','created','image_path','image_alt'])
                ->order(['created' => 'DESC'])
                ->limit(4)
                ->all();

// ================== Upcoming activities for SW dashboard ==================
            $Activities = $this->fetchTable('Activities');
            $A       = $Activities->getAlias(); // 'Activities'
            $today   = FrozenDate::today();
            $nowTime = FrozenTime::now()->format('H:i:s');

// scope: activities the SW owns OR for today's assigned participants
            $assignedPids = (array)$pids;
            $pidCond = !empty($assignedPids)
                ? [$A . '.participant_id IN' => $assignedPids]
                : ['1 = 0'];

            $upcomingActivities = $Activities->find()
                ->where([
                    'OR' => [
                        [$A . '.account_id' => $swId],
                        $pidCond,
                    ],
                    $A . '.status !=' => 'on_hold',
                    // only upcoming-ish states
                    $A . '.status IN' => ['scheduled', 'in_progress'],
                ])
                ->where([
                    'OR' => [
                        // include undated activities (they'll sort last)
                        [$A . '.activity_date IS' => null],

                        // dated upcoming logic
                        [$A . '.activity_date >' => $today],
                        [
                            $A . '.activity_date' => $today,
                            $A . '.start_time >=' => $nowTime,
                        ],
                        [
                            $A . '.activity_date' => $today,
                            $A . '.start_time IS' => null,
                        ],
                    ],
                ])
                ->contain([
                    'Participants' => fn($q) => $q->select(['id','first_name','last_name']),
                    'NdisGoals'    => fn($q) => $q->select(['id','title']),
                ])
                ->orderBy([
                    // dated first, undated last
                    $A . '.activity_date IS NULL' => 'ASC',
                    $A . '.activity_date'         => 'ASC',

                    // time ordering stays the same
                    $A . '.start_time IS NULL'    => 'ASC',
                    $A . '.start_time'            => 'ASC',
                    $A . '.created'               => 'ASC',
                    $A . '.id'                    => 'ASC',
                ])
                ->limit(5)
                ->all();

            $this->set(compact(
                'supportWorker',
                'assignedParticipants',
                'newsEvents',
                'upcomingActivities'
            ));

            return $this->render('home_support_workers');
        }

        // ============ Guardian Dashboard ============
        if ($page === 'home_guardians') {
            $identity = $this->request->getAttribute('identity');
            if (!$identity || strtolower((string)$identity->get('role')) !== 'guardian') {
                $this->Flash->error(__('You are not allowed to view that page.'));
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }

            $accountId = (int)$identity->get('id');
            $access = new AssignmentAccess();
            $guardianPids = $access->guardianParticipantIdsByAccount($accountId);

            $Accounts   = $this->fetchTable('Accounts');
            $Activities = $this->fetchTable('Activities');

            $participants = $Accounts->find()
                ->select(['id', 'first_name', 'last_name', 'date_of_birth'])
                ->where([
                    'Accounts.id IN' => $guardianPids ?: [0],
                    'Accounts.role'  => 'participant',
                ])
                ->contain([
                    'NdisGoals' => fn($q) => $q->find('active')
                        ->select(['id', 'participant_id', 'title', 'description', 'status', 'target_date'])
                        ->orderByAsc('NdisGoals.created'),
                ])
                ->orderByAsc('first_name')
                ->all();


            foreach ($participants as $p) {
                foreach ((array)$p->ndis_goals as $g) {
                    $totalMilestones = $Activities->find()
                        ->where([
                            'goal_id'       => $g->id,
                            'is_milestone'  => 1,
                            'status !='     => 'on_hold',
                        ])
                        ->count();

                    $doneMilestones = $Activities->find()
                        ->where([
                            'goal_id'       => $g->id,
                            'is_milestone'  => 1,
                            'status IN'     => ['done', 'completed'],
                        ])
                        ->count();

                    $totalActs = $Activities->find()
                        ->where([
                            'goal_id'   => $g->id,
                            'status !=' => 'on_hold',
                        ])
                        ->count();

                    $doneActs = $Activities->find()
                        ->where([
                            'goal_id'   => $g->id,
                            'status IN' => ['done', 'completed'],
                        ])
                        ->count();

                    $pct   = 0;
                    $basis = 'status';

                    if ($totalMilestones > 0) {
                        $pct   = (int)round($doneMilestones * 100 / $totalMilestones);
                        $basis = 'milestones';
                    } elseif ($totalActs > 0) {
                        $pct   = (int)round($doneActs * 100 / $totalActs);
                        $basis = 'activities';
                    } elseif ((string)$g->status === 'completed') {
                        $pct   = 100;
                        $basis = 'status';
                    }

                    $g->set('total_milestones', (int)$totalMilestones);
                    $g->set('completed_milestones', (int)$doneMilestones);
                    $g->set('total_activities', (int)$totalActs);
                    $g->set('completed_activities', (int)$doneActs);
                    $g->set('progress_pct', max(0, min(100, (int)$pct)));
                    $g->set('progress_basis', $basis);
                }
            }

            $participantOptions = iterator_to_array($participants);
            $requestedId = (int)($this->request->getQuery('participant_id') ?? 0);
            $ids = array_map(fn($p) => (int)$p->id, $participantOptions);
            $selectedParticipantId = in_array($requestedId, $ids, true)
                ? $requestedId
                : ($participants->count() ? (int)$participants->first()->id : null);

            $selectedParticipant = null;
            foreach ($participants as $p) {
                if ((int)$p->id === $selectedParticipantId) {
                    $selectedParticipant = $p;
                    break;
                }
            }

            $activeStatuses = ['planned', 'in_progress', 'on_hold'];
            $primaryGoal = null;
            if ($selectedParticipant) {
                $active = array_values(array_filter(
                    (array)$selectedParticipant->ndis_goals,
                    fn($g) => in_array((string)$g->status, $activeStatuses, true),
                ));
                if ($active) {
                    usort($active, function ($a, $b) {
                        $ta = $a->target_date ? strtotime((string)$a->target_date) : PHP_INT_MAX;
                        $tb = $b->target_date ? strtotime((string)$b->target_date) : PHP_INT_MAX;
                        return $ta <=> $tb ?: ($a->id <=> $b->id);
                    });
                    $primaryGoal = $active[0];
                } elseif (!empty($selectedParticipant->ndis_goals)) {
                    $primaryGoal = $selectedParticipant->ndis_goals[0];
                }
            }

            $goalProgress = ['pct' => 0, 'done' => 0, 'total' => 0, 'basis' => null];
            if ($primaryGoal) {
                $pct   = (int)($primaryGoal->progress_pct ?? 0);
                $basis = (string)($primaryGoal->progress_basis ?? 'status');

                if (($primaryGoal->total_milestones ?? 0) > 0) {
                    $done  = (int)$primaryGoal->completed_milestones;
                    $total = (int)$primaryGoal->total_milestones;
                } else {
                    $done  = (int)($primaryGoal->completed_activities ?? 0);
                    $total = (int)($primaryGoal->total_activities ?? 0);
                }

                if ((string)$primaryGoal->status === 'completed') {
                    $pct  = 100;
                    $basis = 'status';
                }

                $goalProgress = ['pct' => $pct, 'done' => $done, 'total' => $total, 'basis' => $basis];
            }

            $recentUpdates = [];
            $hasNextUpdates = false;
            if (!empty($guardianPids)) {
                $A = $Activities->getAlias();
                $firstPage = 10;

                $notePredicateSql = implode(' OR ', [
                    "TRIM(COALESCE(ProgressUpdates.support_provided, '')) <> ''",
                    "TRIM(COALESCE(ProgressUpdates.overall_wellbeing, '')) <> ''",
                    "TRIM(COALESCE(ProgressUpdates.progress_toward_goals, '')) <> ''",
                    "TRIM(COALESCE(ProgressUpdates.concerns, '')) <> ''",
                    "TRIM(COALESCE(ProgressUpdates.action_taken, '')) <> ''",
                    "TRIM(COALESCE(ProgressUpdates.next_steps, '')) <> ''",
                ]);
                $notePredicate = $Activities->query()->newExpr()->add("({$notePredicateSql})");

                $updatesQ = $Activities->find()
                    ->where([
                        $A . '.participant_id IN' => $guardianPids,
                        $A . '.status IN'         => ['completed', 'done'],
                    ])
                    ->innerJoinWith('ProgressUpdates', function ($q2) use ($notePredicate) {
                        return $q2->where($notePredicate);
                    })
                    ->contain([
                        'Participants' => fn($q2) => $q2->select(['id','first_name','last_name']),
                        'NdisGoals'    => fn($q2) => $q2->select(['id','title']),
                        'ProgressUpdates' => fn($q2) => $q2->select([
                            'id','activity_id','title',
                            'support_provided','overall_wellbeing','progress_toward_goals',
                            'concerns','action_taken','next_steps',
                            'created',
                        ]),
                    ])
                    ->orderBy([
                        $A . '.finish_time'   => 'DESC',
                        $A . '.start_time'    => 'DESC',
                        $A . '.activity_date' => 'DESC',
                        $A . '.created'       => 'DESC',
                    ])
                    ->limit($firstPage + 1);

                $tmp = $updatesQ->all()->toList();
                if (count($tmp) > $firstPage) {
                    $hasNextUpdates = true;
                    array_pop($tmp);
                }
                $recentUpdates = $tmp;
            }
            // Latest News & Events for guardians (top 4)
            $NewsEvents = $this->fetchTable('NewsEvents');
            $newsEvents = $NewsEvents->find()
                ->select(['id','title','slug','kind','created','image_path','image_alt'])
                ->order(['created' => 'DESC'])
                ->limit(4)
                ->all();

            $this->set(compact(
                'participants',
                'participantOptions',
                'selectedParticipant',
                'selectedParticipantId',
                'primaryGoal',
                'goalProgress',
                'recentUpdates',
                'hasNextUpdates',
                'newsEvents'
            ));

            return $this->render('home_guardians');
        }

        try {
            return $this->render(implode('/', $path));
        } catch (MissingTemplateException $exception) {
            if (Configure::read('debug')) {
                throw $exception;
            }
            throw new NotFoundException();
        }

    }

    public function home()
    {
        if (method_exists($this->Authorization, 'skipAuthorization')) {
            $this->Authorization->skipAuthorization();
        }

        $result = $this->Authentication->getResult();
        if (!$result || !$result->isValid()) {
            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }
        $identity = $this->Authentication->getIdentity();
        $role = strtolower((string)($identity?->get('role') ?? 'public'));

        $map = [
            'admin'         => 'home_admins',
            'guardian'      => 'home_guardians',
            'participant'   => 'home_participants',
            'supportworker' => 'home_support_workers',
            'public'        => 'home',
        ];

        $template = $map[$role] ?? 'home';

        return $this->display($template);
    }

    public function recentUpdates()
    {
        $identity = $this->request->getAttribute('identity');
        if (!$identity || strtolower((string)$identity->get('role')) !== 'guardian') {
            $this->Flash->error(__('You are not allowed to view that page.'));

            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }

        $q         = trim((string)$this->request->getQuery('q', ''));
        $milestone = (string)$this->request->getQuery('milestone', 'all'); // all|1|0
        $from      = (string)$this->request->getQuery('from', '');
        $to        = (string)$this->request->getQuery('to', '');

        $access       = new AssignmentAccess();
        $guardianPids = $access->guardianParticipantIdsByAccount((int)$identity->get('id'));
        $allowedPids  = !empty($guardianPids) ? $guardianPids : [0];

        $Activities = $this->fetchTable('Activities');
        $A = $Activities->getAlias(); // 'Activities'

        $notePredicateSql = implode(' OR ', [
            "TRIM(COALESCE(ProgressUpdates.support_provided, '')) <> ''",
            "TRIM(COALESCE(ProgressUpdates.overall_wellbeing, '')) <> ''",
            "TRIM(COALESCE(ProgressUpdates.progress_toward_goals, '')) <> ''",
            "TRIM(COALESCE(ProgressUpdates.concerns, '')) <> ''",
            "TRIM(COALESCE(ProgressUpdates.action_taken, '')) <> ''",
            "TRIM(COALESCE(ProgressUpdates.next_steps, '')) <> ''",
        ]);
        $notePredicate = $Activities->query()->newExpr()->add("({$notePredicateSql})");

        $query = $Activities->find()
            ->contain([
                'Participants' => function ($q2) {
                    return $q2->select(['id','first_name','last_name']);
                },
                'NdisGoals' => function ($q2) {
                    return $q2->select(['id','title']);
                },
                'ProgressUpdates' => function ($q2) {
                    return $q2->select([
                        'id','activity_id','title',
                        'support_provided','overall_wellbeing','progress_toward_goals',
                        'concerns','action_taken','next_steps',
                        'created',
                    ])
                        ->orderDesc('ProgressUpdates.created');
                },
            ])
            ->where([
                "{$A}.participant_id IN" => $allowedPids,
                "{$A}.status IN"         => ['completed', 'done'],
            ])
            ->innerJoinWith('ProgressUpdates', function ($q2) use ($notePredicate) {
                return $q2->where($notePredicate);
            })
            ->leftJoinWith('Participants')
            ->leftJoinWith('NdisGoals')
            ->enableAutoFields(true)
            ->distinct(["{$A}.id"]);

        if ($q !== '') {
            $like = '%' . str_replace(['%','_'], ['\\%','\\_'], $q) . '%';
            $query->where(function ($exp) use ($A, $like) {
                /** @var \Cake\Database\Expression\QueryExpression $exp */
                $or = $exp->or([]);
                $or->like("{$A}.title", $like)
                    ->like("{$A}.description", $like)
                    ->like('Participants.first_name', $like)
                    ->like('Participants.last_name', $like)
                    ->like('NdisGoals.title', $like)
                    ->like('ProgressUpdates.support_provided', $like)
                    ->like('ProgressUpdates.overall_wellbeing', $like)
                    ->like('ProgressUpdates.progress_toward_goals', $like)
                    ->like('ProgressUpdates.concerns', $like)
                    ->like('ProgressUpdates.action_taken', $like)
                    ->like('ProgressUpdates.next_steps', $like)
                    ->like('ProgressUpdates.title', $like);

                return $or;
            });
        }

        if ($milestone === '1') {
            $query->where(["{$A}.is_milestone" => 1]);
        } elseif ($milestone === '0') {
            $query->where(["{$A}.is_milestone" => 0]);
        }

        if ($from !== '') {
            $query->where(["{$A}.activity_date >=" => $from]);
        }
        if ($to !== '') {
            $query->where(["{$A}.activity_date <=" => $to]);
        }

        $query
            ->orderByDesc("{$A}.activity_date")
            ->orderByDesc("{$A}.finish_time")
            ->orderByDesc("{$A}.start_time")
            ->orderByDesc("{$A}.id");

        $this->paginate = [
            'limit' => 10,
            'order' => [],
        ];
        $updates = $this->paginate($query);

        $this->set(compact('updates'));
        $this->viewBuilder()->setTemplatePath('Pages')->setTemplate('recent_updates');

        if ($this->request->is('ajax')) {
            $this->viewBuilder()->setLayout('ajax');
        }

        return $this->render();
    }
}
