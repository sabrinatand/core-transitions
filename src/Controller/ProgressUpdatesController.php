<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\FrozenTime;
use Cake\Http\Exception\InternalErrorException;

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
        $request   = $this->request;
        $progressUpdate = $this->ProgressUpdates->newEmptyEntity();

        $activityId = (int)($request->getQuery('activity_id') ?? 0);
        $isModal    = ((string)$request->getQuery('modal') === '1');
        $backUrl    = $request->getQuery('back') ?: $request->getData('back');
        $isAjax     = $request->is('ajax') || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json');

        // Non-modal GET should be a 500 (unchanged)
        if (!$isModal && $request->is('get')) {
            throw new InternalErrorException('Direct access to this endpoint is not allowed.');
        }

        // Lock fields if launched from an Activity (so policy has context)
        $activity = null;
        $locked   = false;
        if ($activityId) {
            $activity = $this->ProgressUpdates->Activities->find()
                ->contain(['Participants', 'SupportWorkers'])
                ->where(['Activities.id' => $activityId])
                ->first();

            if ($activity) {
                $locked = true;
                $progressUpdate->activity_id    = (int)$activity->id;
                $progressUpdate->participant_id = (int)$activity->participant_id;
                $progressUpdate->account_id     = (int)$activity->account_id;
                $progressUpdate->start_time     = $activity->start_time;
                $progressUpdate->finish_time    = $activity->finish_time;
            }
        }

        // Authorize ONLY when we have enough context
        // - GET modal with locked activity: OK to authorize now (participant_id is set)
        if ($request->is('get') && $isModal && $locked) {
            $this->Authorization->authorize($progressUpdate, 'add');
        }

        if ($request->is(['post', 'put', 'patch'])) {
            // Apply posted data
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $request->getData());

            // If locked to an activity, re-enforce server-side (don’t trust client)
            if ($locked && $activity) {
                $progressUpdate->activity_id    = (int)$activity->id;
                $progressUpdate->participant_id = (int)$activity->participant_id;
                $progressUpdate->account_id     = (int)$activity->account_id;
                $progressUpdate->start_time     = $activity->start_time;
                $progressUpdate->finish_time    = $activity->finish_time;
            }

            // Authorize on POST after patching (participant_id now set for policy)
            $this->Authorization->authorize($progressUpdate, 'add');

            if ($this->ProgressUpdates->save($progressUpdate)) {
                // Always set flash so the next page can show it
                $this->Flash->success(__('The shift note has been saved.'));

                // Compute return target
                $ref    = $this->getRequest()->referer(true);
                $target = $backUrl ?: ($ref ?: ['controller' => 'Activities', 'action' => 'index']);

                if ($isAjax || $isModal) {
                    $redirect = is_string($target) ? $target : $this->Url->build($target);
                    return $this->response->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'  => true,
                            'redirect' => $redirect,
                            'reload'   => true,
                            'id'       => (int)$progressUpdate->id,
                        ], JSON_UNESCAPED_UNICODE));
                }

                return $this->redirect($target);
            }

            // Validation / save failed
            if ($isAjax || $isModal) {
                return $this->response->withStatus(422)
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'message' => __('Please fix the highlighted fields.'),
                        'errors'  => $progressUpdate->getErrors()
                    ], JSON_UNESCAPED_UNICODE));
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
            // Render the modal element on GET ?modal=1 (and also on failed POST if you want)
            $this->viewBuilder()->setLayout('ajax');
            $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked','backUrl'));
            return $this->render('/element/add_shift_note_modal');
        }

        // Full-page fallback (only reachable after non-AJAX POST failure)
        $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked'));
    }




    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);

        $progressUpdate = $this->ProgressUpdates->get($id);
        $this->Authorization->authorize($progressUpdate, 'delete');

        $activityId = $progressUpdate->activity_id ?? null;
        $back       = (string)$this->request->getQuery('back', '');

        $ok = $this->ProgressUpdates->delete($progressUpdate);
        if ($ok) {
            $this->Flash->success(__('The shift note has been deleted.'));
        } else {
            $this->Flash->error(__('The shift note could not be deleted. Please, try again.'));
        }

        $fallback = $activityId
            ? ['controller' => 'Activities', 'action' => 'view', $activityId]
            : ['action' => 'index'];

        if ($this->request->is('ajax')) {
            $this->set([
                'success'  => (bool)$ok,
                'redirect' => $back !== '' ? $back : $this->Url->build($fallback),
            ]);
            $this->viewBuilder()->setOption('serialize', ['success', 'redirect']);
            return;
        }

        if ($back !== '') {
            return $this->redirect($back);
        }

        return $this->redirect($fallback);
    }

}
