<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\FrozenTime;

class ProgressUpdatesController extends AppController
{
    public function index()
    {
        $order = $this->request->getQuery('order', 'latest');
        $dir = ($order === 'oldest') ? 'ASC' : 'DESC';

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));
        $allowed = ['admin', 'supportworker'];
        if (!$identity || !in_array($role, $allowed, true)) {
            $this->Flash->error(__('You are not allowed to access shift note.'));
            return $this->redirect('/');
        }

        $query = $this->ProgressUpdates
            ->find()
            ->contain([
                'Participants',
                'Accounts',
                'Activities' => ['NdisGoals'],
            ])
            ->orderBy(['ProgressUpdates.created' => $dir]);

        $query = $this->Authorization->applyScope($query, 'index');
        $progressUpdates = $this->paginate($query);
        $this->set(compact('progressUpdates', 'order'));
    }

    public function view($id = null)
    {
        $progressUpdate = $this->ProgressUpdates->get($id, [
            'contain' => [
                'Participants',
                'Accounts',
                'Activities' => ['NdisGoals'],
            ]
        ]);
        $this->Authorization->authorize($progressUpdate, 'view');
        $redirect = $this->request->getQuery('redirect');
        if (!$redirect) {
            $redirect = ['controller' => 'Activities', 'action' => 'view', $progressUpdate->activity_id];
        }
        $this->set(compact('progressUpdate', 'redirect'));
    }

    public function add()
    {
        $progressUpdate = $this->ProgressUpdates->newEmptyEntity();

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $activityId = (int)$this->request->getQuery('activity_id');
        $activity = null;
        $locked = false;

        if ($activityId) {
            $activity = $this->ProgressUpdates->Activities->get($activityId, [
                'contain' => ['Participants', 'SupportWorkers', 'NdisGoals', 'ProgressUpdates']
            ]);
            if ($activity->start_time === null || $activity->start_time === '' ||
                $activity->finish_time === null || $activity->finish_time === '') {
                $this->Flash->error(__('This activity has no start/finish time. Please set the times on the activity first.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $activity->id]);
            }
            if (!empty($activity->progress_updates)) {
                $this->Flash->error(__('This activity already has a shift note. You cannot add another one.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $activity->id]);
            }

            if ($activity->status !== 'done') {
                $this->Flash->error(__('You can only add a shift note after the activity is done.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $activity->id]);
            }

            $progressUpdate->activity_id    = $activity->id;
            $progressUpdate->participant_id = $activity->participant_id;
            $progressUpdate->account_id     = $activity->account_id;
            $locked = true;
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($role === 'supportworker') {
                $data['account_id'] = $identity->get('id');
            }

            if ($activity) {
                // Ensure IDs from activity
                $data['activity_id']    = $activity->id;
                $data['participant_id'] = $activity->participant_id;
                $data['account_id']     = $activity->account_id;

                // Coerce start/finish to H:i:s because DB columns are TIME
                $toHms = function ($val): ?string {
                    if ($val instanceof \DateTimeInterface) return (new FrozenTime($val))->format('H:i:s');
                    $raw = trim((string)$val);
                    if ($raw === '') return null;
                    try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
                };
                $data['start_time']  = $toHms($activity->start_time);
                $data['finish_time'] = $toHms($activity->finish_time);
            }

            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $data);
            $this->Authorization->authorize($progressUpdate, 'add');

            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The shift note has been saved.'));
                return $this->redirect(['controller' => 'Activities', 'action' => 'view', $progressUpdate->activity_id]);
            }

            $errs = $progressUpdate->getErrors();
            if ($errs) {
                $this->log('ProgressUpdates save failed: ' . print_r($errs, true), 'error');
            }
            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        if (!$locked) {
            if ($role === 'supportworker') {
                $participants = $this->ProgressUpdates->Participants
                    ->find('list')
                    ->matching('ParticipantSupportWorkers', function ($q) use ($identity) {
                        return $q->where(['ParticipantSupportWorkers.account_id' => $identity->get('id')]);
                    })
                    ->all();

                $accounts = $this->ProgressUpdates->Accounts
                    ->find('list')
                    ->where(['Accounts.id' => $identity->get('id')])
                    ->all();
            } else {
                $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
                $accounts = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
            }

            $activities = $this->ProgressUpdates->Activities->find('list', limit: 200)->all();
        } else {
            $participants = $accounts = $activities = [];
        }

        $this->set(compact('progressUpdate', 'participants', 'accounts', 'activities', 'activity', 'locked'));
    }

    public function edit($id = null)
    {
        $progressUpdate = $this->ProgressUpdates->get($id, [
            'contain' => [
                'Participants',        // PU->participant (Accounts alias)
                'Accounts',            // PU->account (support worker)
                'Activities' => [      // Load Activity context like in add()
                    'Participants',     // Activity->participant
                    'SupportWorkers',   // Activity->support_worker
                ],
            ]
        ]);

        $this->Authorization->authorize($progressUpdate, 'edit');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());
            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The shift note has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        // Lists not required on edit (fields are readonly), but keep if you still render select lists elsewhere
        $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
        $accounts     = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
        $activities   = $this->ProgressUpdates->Activities->find('list', limit: 200)->all();

        $this->set(compact('progressUpdate', 'participants', 'accounts', 'activities'));
    }


    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $progressUpdate = $this->ProgressUpdates->get($id);
        $this->Authorization->authorize($progressUpdate, 'delete');

        if ($this->ProgressUpdates->delete($progressUpdate)) {
            $this->Flash->success(__('The shift note has been deleted.'));
        } else {
            $this->Flash->error(__('The shift note could not be deleted. Please, try again.'));
        }
        return $this->redirect(['action' => 'index']);
    }
}
