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

        $Participants = $this->fetchTable('Participants');
        $participant = null;
        $participantId = null;

        // ----- Filters -----
        $from = $this->request->getQuery('from') ?: null;
        $to   = $this->request->getQuery('to')   ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;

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
        $rawFrom = $from; $rawTo = $to;
        $from = $sanitizeDt($from);
        $to   = $sanitizeDt($to);
        if (($rawFrom && !$from) || ($rawTo && !$to)) {
            $this->Flash->error(__('Please enter dates with a 4-digit year (1000–9999).'));
        }

        // Who are we viewing?
        if ($role === 'participant') {
            $participant = $Participants->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['account_id' => $identity->get('id')])
                ->first();
            $participantId = $participant?->id;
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
            $participantId = (int)($this->request->getQuery('participant_id') ?? 0);

            if ($participantId) {
                $participant = $Participants->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantId])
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
                    ->contain(['Goals', 'Milestones', 'Accounts', 'Participants'])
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
                $query = $this->Activities->find()
                    ->contain(['Goals', 'Milestones', 'Accounts', 'Participants'])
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

        $query = $this->Authorization->applyScope($query, 'index');
        $activities = $this->paginate($query, ['limit' => 20]);

        // Goals
        if ($participant) {
            $goalOptions = $this->Activities->Goals->find()
                ->select(['id','title','participant_id'])
                ->where(['participant_id' => (int)$participant->id])
                ->orderByAsc('title')
                ->all();
        } else {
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
                        return $q->matching('Accounts', function ($q2) use ($identity) {
                            return $q2->where(['Accounts.id' => $identity->get('id')]);
                        });
                    })
                    ->orderByAsc('Participants.first_name')
                    ->distinct(['Participants.id'])
                    ->all();
            } else {
                $participantOptions = $Participants->find()
                    ->select(['id','first_name','last_name'])
                    ->orderByAsc('first_name')
                    ->all();
            }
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
            'viewMode'
        ));
    }

    /**
     * View method
     */
    public function view($id = null)
    {
        $activity = $this->Activities->get($id, contain: [
            'Goals',
            'Milestones',
            'Accounts',
            'Participants'
        ]);
        $this->Authorization->authorize($activity, 'view');
        $queryParams = $this->request->getQueryParams();
        if (!empty($queryParams)) {
            $backUrl = ['action' => 'index', '?' => $queryParams];
        } else {
            $backUrl = $this->referer(['action' => 'index'], true);
        }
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

        $contextGoal        = null;
        $contextParticipant = null;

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

        if (!$contextGoal && $participantIdQuery) {
            $contextParticipant = $this->Activities->Participants->find()
                ->select(['id', 'first_name', 'last_name'])
                ->where(['Participants.id' => $participantIdQuery])
                ->first();
            if ($contextParticipant) {
                $activity->participant_id = (int)$contextParticipant->id;
            }
        }

        if ($role === 'supportworker') {
            $activity->support_worker_id = $accountId;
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
                $activity->support_worker_id = $accountId;
            }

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

        if ($contextGoal) {
            $goals       = [];
            $participants= [];
        } elseif ($contextParticipant) {
            $goals = $this->Activities->Goals->find(type: 'list')
                ->where(['participant_id' => (int)$contextParticipant->id])
                ->orderByAsc('title')
                ->all();
            $participants = [];
        } else {
            $goals = $this->Activities->Goals->find(type: 'list', options: ['limit' => 200])
                ->orderByAsc('title')->all();
            $participants = $this->Activities->Participants->find(type: 'list', options: ['limit' => 200])
                ->orderByAsc('first_name')->all();
        }

        $milestones = $this->Activities->Milestones->find(type: 'list', options: ['limit' => 200])
            ->orderByAsc('title')->all();
        $supportWorkers = $this->Activities->Accounts->find(type: 'list', options: ['limit' => 200])
            ->where(['role' => 'supportworker'])
            ->orderByAsc('first_name')->all();
        $backUrl = $this->request->getQuery('back') ?? $this->referer(['action' => 'index'], true);
        $this->set(compact('activity', 'backUrl','contextGoal', 'contextParticipant', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }

    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []);
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        if (!$this->request->is(['patch', 'post', 'put'])) {
            $this->Authorization->authorize($activity, 'edit');
        }

        $originalParticipantId   = (int)$activity->participant_id;
        $originalSupportWorkerId = (int)$activity->support_worker_id;

        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($role === 'supportworker') {
                $activity->participant_id = $originalParticipantId;
                $activity->support_worker_id = $identity->get('id') ?? $originalSupportWorkerId;
            }

            $this->Authorization->authorize($activity, 'edit');

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));
                return $this->redirect(['action' => 'index', '?' => $this->request->getQueryParams()]);
            }
            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        $goals = $this->Activities->Goals->find(type: 'list', options: ['limit' => 200])
            ->orderByAsc('title')->all();
        $milestones = $this->Activities->Milestones->find(type: 'list', options: ['limit' => 200])
            ->orderByAsc('title')->all();
        $supportWorkers = $this->Activities->Accounts->find(type: 'list', options: ['limit' => 200])
            ->where(['role' => 'supportworker'])
            ->orderByAsc('first_name')->all();
        $participants = $this->Activities->Participants->find(type: 'list', options: ['limit' => 200])
            ->orderByAsc('first_name')->all();
        $backUrl = $this->request->getQuery('back') ?? $this->referer(['action' => 'index'], true);
        $this->set(compact('activity', 'backUrl','goals', 'milestones', 'supportWorkers', 'participants'));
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
            if ($identity->get('id') !== $activity->support_worker_id) {
                $this->Flash->error(__('You cannot delete activities that are not yours.'));
                return $this->redirect(['action' => 'view', $activity->id]);
            }
        }

        $this->Authorization->authorize($activity, 'delete');

        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index', '?' => $this->request->getQueryParams()]);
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
