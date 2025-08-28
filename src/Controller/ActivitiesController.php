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
        // $this->Authorization->skipAuthorization(); // keep skipped (we WANT auth scopes)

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
        } else {
            // admin/support worker – can pass ?participant_id=#
            $participantId = (int)($this->request->getQuery('participant_id') ?? 0);

            if ($role === 'supportworker') {
                // resolve support worker and enforce linkage
                $SupportWorkers = $this->fetchTable('SupportWorkers');
                $sw = $SupportWorkers->find()
                    ->select(['id'])
                    ->where(['account_id' => $identity->get('id')])
                    ->first();

                if ($sw) {
                    $Links = $this->fetchTable('ParticipantSupportWorkers');

                    if (!$participantId) {
                        // Default to first linked participant if none provided
                        $first = $Links->find()
                            ->select(['participant_id'])
                            ->where(['support_worker_id' => $sw->id])
                            ->orderByAsc('participant_id')
                            ->first();
                        $participantId = $first?->participant_id ?? 0;
                    } else {
                        // If provided, ensure this SW is linked to that participant
                        $linked = $Links->exists([
                            'support_worker_id' => $sw->id,
                            'participant_id'    => $participantId,
                        ]);
                        if (!$linked) {
                            $this->Flash->error(__('You are not linked to that participant.'));
                            return $this->redirect(['controller' => 'Participants', 'action' => 'index']);
                        }
                    }
                }
            }

            // Admin: default to first participant if none provided
            if ($role === 'admin' && !$participantId) {
                $first = $Participants->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->orderByAsc('first_name')
                    ->first();
                $participantId = $first?->id ?? 0;
            }

            if ($participantId) {
                $participant = $Participants->find()
                    ->select(['id', 'first_name', 'last_name'])
                    ->where(['id' => $participantId])
                    ->first();
            }

            // === IMPORTANT CHANGE: no redirect anymore ===
            // If we still have no participant (e.g., SW with no links; empty system),
            // render the page with an empty list rather than erroring out.
            if (!$participant) {
                if ($role === 'supportworker') {
                    $this->Flash->info(__('You are not currently linked to any participants.'));
                } else {
                    $this->Flash->info(__('No participants found.'));
                }

                $activities = $this->paginate(
                    $this->Activities->find()->where(['1 = 0']),
                    ['limit' => 20]
                );

                // Goals for filter dropdown
                $goalOptions = [];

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
                        $participantOptions = $Participants->find()
                            ->select(['id','first_name','last_name'])
                            ->orderByAsc('first_name')
                            ->all();
                    }
                }

                $from   = $this->request->getQuery('from') ?: null;
                $to     = $this->request->getQuery('to')   ?: null;
                $goalId = $this->request->getQuery('goal_id') ?: null;

                $this->set(compact(
                    'activities',
                    'participant',
                    'goalOptions',
                    'from',
                    'to',
                    'goalId',
                    'participantOptions'
                ));
                return; // render with empty list
            }
        }

        // ----- Filters -----
        $from   = $this->request->getQuery('from') ?: null;
        $to     = $this->request->getQuery('to')   ?: null;
        $goalId = $this->request->getQuery('goal_id') ?: null;

        $query = $this->Activities->find('recentForParticipant', [
            'participant_id' => (int)$participant->id,
            'from' => $from,
            'to' => $to,
            'goal_id' => $goalId,
        ]);

        // Keep authorization scope!
        $query = $this->Authorization->applyScope($query, 'index');

        $activities = $this->paginate($query, ['limit' => 20]);

        // Goals for filter dropdown
        $goalOptions = $this->Activities->Goals->find()
            ->select(['id','title'])
            ->where(['participant_id' => (int)$participant->id])
            ->orderByAsc('title')
            ->all();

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
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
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
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activity = $this->Activities->newEmptyEntity();

        $goalId = (int)$this->request->getQuery('goal_id');
        $contextGoal = null;

        if ($goalId) {
            $contextGoal = $this->Activities->Goals->find()
                ->contain(['Participants'])
                ->where(['Goals.id' => $goalId])
                ->first();
            if ($contextGoal) {
                $activity->goal_id        = $contextGoal->id;
                $activity->participant_id = $contextGoal->participant_id;
            }
        }

        $identity = $this->request->getAttribute('identity');
        if ($identity && $identity->get('role') === 'supportworker') {
            $SupportWorkers = $this->fetchTable('SupportWorkers');
            $sw = $SupportWorkers->find()
                ->where(['account_id' => $identity->get('id')])
                ->first();
            if ($sw) {
                $activity->support_worker_id = $sw->id;
            }
        }

        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($contextGoal) {
                $activity->goal_id        = $contextGoal->id;
                $activity->participant_id = $contextGoal->participant_id;
            }

            if (isset($sw) && $sw) {
                $activity->support_worker_id = $sw->id;
            }

            // entity authorization (add) — supports admin or support worker assigned to the participant
            $this->Authorization->authorize($activity, 'add');

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($contextGoal) {
                    return $this->redirect(['controller' => 'NdisGoals', 'action' => 'view', $contextGoal->id]);
                }
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        $goals = $contextGoal ? [] : $this->Activities->Goals->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $participants = $contextGoal ? [] : $this->Activities->Participants->find(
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


        $this->set(compact('activity', 'contextGoal', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }


    /**
     * Edit method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []);

        // entity authorization (edit) — admin OR support worker assigned to the participant
        $this->Authorization->authorize($activity, 'edit');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());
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
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activity = $this->Activities->get($id);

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
