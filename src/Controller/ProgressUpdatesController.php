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

        $activityId = (int)($this->request->getQuery('activity_id') ?? 0);
        $isModal    = ((string)$this->request->getQuery('modal') === '1');
        $backUrl    = $this->request->getQuery('back');

        // Authorization
        $this->Authorization->authorize($progressUpdate, 'add');

        // Lock fields if launched from an Activity
        $activity = null;
        $locked   = false;
        if ($activityId) {
            $activity = $this->ProgressUpdates->Activities->find()
                ->contain(['Participants', 'SupportWorkers'])
                ->where(['Activities.id' => $activityId])
                ->first();

            if ($activity) {
                $locked = true;
                $progressUpdate->activity_id    = $activity->id;
                $progressUpdate->participant_id = $activity->participant_id;
                $progressUpdate->account_id     = $activity->account_id;
                $progressUpdate->start_time     = $activity->start_time;
                $progressUpdate->finish_time    = $activity->finish_time;
            }
        }

        if ($this->request->is('post')) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $this->request->getData());

            if ($this->ProgressUpdates->save($progressUpdate)) {
                // Always set flash so the next page can show it
                $this->Flash->success(__('The shift note has been saved.'));

                // Compute return target
                $target = $backUrl ?: $this->referer(true)
                    ?: ['controller' => 'Activities', 'action' => 'index'];

                // If AJAX (including modal submit intercepted by JS), return JSON
                if ($this->request->is('ajax')) {
                    $redirect = is_string($target) ? $target : $this->Url->build($target);
                    return $this->response->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'  => true,
                            'redirect' => $redirect,
                            'reload'   => true
                        ]));
                }

                // Non-AJAX post: do a normal redirect so flash renders
                return $this->redirect($target);
            }

            // Validation / save failed
            if ($this->request->is('ajax')) {
                return $this->response->withStatus(422)
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'message' => __('Please fix the highlighted fields.'),
                        'errors'  => $progressUpdate->getErrors()
                    ]));
            }

            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        // Select options (only when not locked)
        $participants = $locked ? [] : $this->ProgressUpdates->Participants->find('list', ['limit' => 200])->toArray();
        $accounts     = $locked ? [] : $this->ProgressUpdates->Accounts->find('list', [
            'limit' => 200,
            'conditions' => ['role' => 'supportworker']
        ])->toArray();
        $activities   = $locked ? [] : $this->ProgressUpdates->Activities->find('list', ['limit' => 200])->toArray();

        if ($isModal) {
            // Render the modal element
            $this->viewBuilder()->setLayout('ajax');
            $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked','backUrl'));
            return $this->render('/element/add_shift_note_modal');
        }

        // Full page fallback
        $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked'));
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
