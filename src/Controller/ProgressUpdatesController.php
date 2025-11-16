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
        $request        = $this->request;
        $progressUpdate = $this->ProgressUpdates->newEmptyEntity();

        $activityId = (int)($request->getQuery('activity_id') ?? 0);
        $isModal    = ((string)$request->getQuery('modal') === '1');
        $backUrl    = $request->getQuery('back') ?: $request->getData('back');
        $accept     = strtolower($request->getHeaderLine('Accept'));
        $isAjax     = $request->is('ajax') || str_contains($accept, 'application/json');

        if (!$isModal && $request->is('get')) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to this endpoint is not allowed.');
        }

        $activity = null;
        $locked   = false;
        if ($activityId) {
            $activity = $this->ProgressUpdates->Activities->find()
                ->contain([
                    'Participants',
                    'Accounts' => function ($q) {
                        return $q->select(['id','first_name','last_name','email','role']);
                    }
                ])
                ->select([
                    'Activities.id','Activities.participant_id','Activities.account_id',
                    'Activities.start_time','Activities.finish_time','Activities.title','Activities.status'
                ])
                ->where(['Activities.id' => $activityId])
                ->first();

            if ($activity) {
                $locked = true;
            }
        }

        // Pre-fill the entity with activity context so policies can see participant/account
        if ($activity && $locked) {
            $progressUpdate->activity_id    = (int)$activity->id;
            $progressUpdate->participant_id = (int)$activity->participant_id;
            $progressUpdate->account_id     = (int)($activity->account_id ?? 0);
        }

        // GET (modal) -> render element
        if ($request->is('get') && $isModal) {
            $this->Authorization->authorize($progressUpdate, 'add');

            $participants = $locked ? [] : $this->ProgressUpdates->Participants->find('list', ['limit' => 200])->toArray();
            $accounts     = $locked ? [] : $this->ProgressUpdates->Accounts->find('list', [
                'limit'      => 200,
                'conditions' => ['role' => 'supportworker']
            ])->toArray();
            $activities   = $locked ? [] : $this->ProgressUpdates->Activities->find('list', ['limit' => 200])->toArray();

            $this->viewBuilder()->setLayout('ajax');
            $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked','backUrl'));
            return $this->render('/element/add_shift_note_modal');
        }

        // POST/PUT/PATCH -> create
        if ($request->is(['post','put','patch'])) {
            $postData = (array)$request->getData();

            if ($locked && $activity) {

                $postData['activity_id']    = (int)$activity->id;
                $postData['participant_id'] = (int)$activity->participant_id;

                $accountId = (int)($activity->account_id ?? 0);
                if ($accountId <= 0) {
                    $identity  = $this->request->getAttribute('identity');
                    $idRole    = strtolower((string)($identity?->get('role') ?? ''));
                    $idAccount = (int)($identity?->get('id') ?? 0);

                    if ($idAccount > 0 && in_array($idRole, ['supportworker','admin','administrator','superadmin'], true)) {
                        $accountId = $idAccount;
                    } else {
                        $errPayload = [
                            'success' => false,
                            'message' => __('This activity has no assigned support worker. Please assign one first.'),
                            'errors'  => ['account_id' => [__('Support worker is required for a shift note.')]],
                        ];
                        if ($isAjax || $isModal) {
                            return $this->response->withStatus(422)->withType('application/json')
                                ->withStringBody(json_encode($errPayload, JSON_UNESCAPED_UNICODE));
                        }
                        $this->Flash->error($errPayload['message']);
                        return $this->redirect($this->referer(true));
                    }
                }
                $postData['account_id']  = $accountId;

                $postData['start_time']  = $activity->start_time;
                $postData['finish_time'] = $activity->finish_time;
            }

            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, $postData);
            $this->Authorization->authorize($progressUpdate, 'add');

            if ($this->ProgressUpdates->save($progressUpdate)) {

                $actId = (int)($progressUpdate->activity_id ?? 0);
                if ($actId > 0) {
                    $Activities = $this->ProgressUpdates->Activities;
                    $act        = $activity ?: $Activities->get($actId);
                    $curStatus  = strtolower((string)($act->status ?? ''));
                    if (!in_array($curStatus, ['done','completed'], true)) {
                        $act = $Activities->patchEntity($act, ['status' => 'done'], ['validate' => false]);
                        // 忽略失败，不阻断主流程
                        try { $Activities->save($act); } catch (\Throwable $e) {}
                    }
                }

                $target = $backUrl ?: $this->getRequest()->referer(true);
                if (!$target) {
                    if (!empty($progressUpdate->participant_id)) {
                        $target = [
                            'controller' => 'Participants',
                            'action'     => 'view',
                            (int)$progressUpdate->participant_id,
                            '?' => ['modal' => 1, 'tab' => 'goals']
                        ];
                    } else {
                        $target = ['controller' => 'Activities', 'action' => 'index'];
                    }
                }
                $redirect = \Cake\Routing\Router::url($target, false);

                if ($isAjax || $isModal) {
                    $participantId = (int)($progressUpdate->participant_id
                        ?? ($activity->participant_id ?? 0));

                    $viewUrl = $actId > 0
                        ? \Cake\Routing\Router::url([
                            'controller' => 'Activities',
                            'action'     => 'viewShiftNote',
                            $actId,
                            '?' => ['modal' => 1, 'back' => $backUrl ?: $this->getRequest()->referer(true)]
                        ], false)
                        : null;

                    // this is where we want the browser to go if the modal was opened from a PV / list
                    $redirect = $backUrl ?: $this->getRequest()->referer(true) ?: \Cake\Routing\Router::url(
                        ['controller' => 'Activities', 'action' => 'index'],
                        false
                    );

                    // set the normal server flash even for AJAX
                    $this->Flash->success(__('The shift note has been saved.'));

                    return $this->response->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'        => true,
                            'created'        => true,
                            'activity_id'    => $actId,
                            'participant_id' => $participantId,
                            'shift_note_id'  => (int)$progressUpdate->id,
                            'view_url'       => $viewUrl,
                            'redirect'       => $redirect,    // tell the front-end where to go
                            'reload'         => true          // force refresh, like complete activity
                        ], JSON_UNESCAPED_UNICODE));
                }


                $this->Flash->success(__('The shift note has been saved.'));
                return $this->redirect($redirect);
            }

            $errors = $progressUpdate->getErrors();
            if ($isAjax || $isModal) {
                return $this->response->withStatus(422)
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => __('Please fix the highlighted fields.'),
                        'errors'  => $errors
                    ], JSON_UNESCAPED_UNICODE));
            }

            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        $participants = $locked ? [] : $this->ProgressUpdates->Participants->find('list', ['limit' => 200])->toArray();
        $accounts     = $locked ? [] : $this->ProgressUpdates->Accounts->find('list', [
            'limit'      => 200,
            'conditions' => ['role' => 'supportworker']
        ])->toArray();
        $activities   = $locked ? [] : $this->ProgressUpdates->Activities->find('list', ['limit' => 200])->toArray();

        $this->set(compact('progressUpdate','participants','accounts','activities','activity','locked','backUrl'));

        // Only modal/AJAX usage is supported – do not render a full-page add.php
        if ($request->is('ajax') || $isModal || $request->is(['post','put','patch'])) {
            $this->viewBuilder()->setLayout('ajax');
            return $this->render('/element/add_shift_note_modal');
        }

        // Absolute fallback: treat any other access as invalid
        throw new \Cake\Http\Exception\InternalErrorException('Direct access to this endpoint is not allowed.');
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
    public function edit($id = null)
    {
        $progressUpdate = $this->ProgressUpdates->get($id, [
            'contain' => [
                'Participants',
                'Accounts',
                'Activities' => ['Participants', 'SupportWorkers'],
            ]
        ]);
        $this->Authorization->authorize($progressUpdate, 'edit');

        $req        = $this->request;
        $activityId = (int)($progressUpdate->activity_id ?? 0);
        $isModal    = ((string)$req->getQuery('modal') === '1');

        // ---- helpers
        $absUrl = function ($urlLike): string {
            return \Cake\Routing\Router::url($urlLike, true);
        };
        $sanitizeBack = function (?string $raw): string {
            $raw = trim((string)$raw);
            if ($raw === '') {
                return '';
            }
            if (!preg_match('~^https?://~i', $raw)) {
                return '';
            }
            try {
                $u       = new \Cake\Http\Uri($raw);
                $reqHost = (string)$this->getRequest()->host();
                $hostOk  = $u->getHost() === $reqHost;
                $schemeOk = in_array($u->getScheme(), ['http', 'https'], true);
                return ($hostOk && $schemeOk) ? (string)$u : '';
            } catch (\Throwable $e) {
                return '';
            }
        };
        // Upstream page (Activities view, list, etc.) – used as ?back= on the shift note view.
        $backParamRaw = (string)($req->getData('back') ?: $req->getQuery('back') ?: '');
        $upstreamAbs  = $sanitizeBack($backParamRaw);

        if ($upstreamAbs === '') {
            if ($activityId > 0) {
                $upstreamAbs = $absUrl(['controller' => 'Activities', 'action' => 'view', $activityId]);
            } else {
                $upstreamAbs = $absUrl(['controller' => 'Activities', 'action' => 'index']);
            }
        }

        // Canonical redirect after saving: always the shift note view, carrying upstream in ?back=
        $viewAbs = $absUrl([
            'controller' => 'ProgressUpdates',
            'action'     => 'view',
            $progressUpdate->id,
            '?'          => array_filter(['back' => $upstreamAbs]),
        ]);

        // Block the old full-page edit URL – only modal/AJAX is supported
        if ($req->is('get') && !$isModal) {
            throw new \Cake\Http\Exception\InternalErrorException('Direct access to this endpoint is not allowed.');
        }

        $accept = strtolower($req->getHeaderLine('Accept'));
        $isAjax = $req->is('ajax') || str_contains($accept, 'application/json');

        $participants = $this->ProgressUpdates->Participants->find('list', limit: 200)->all();
        $accounts     = $this->ProgressUpdates->Accounts->find('list', limit: 200)->all();
        $activities   = $this->ProgressUpdates->Activities->find('list', limit: 200)->all();

        // GET + modal=1 => return the edit modal HTML (for AJAX fetch)
        if ($req->is('get') && (string)$req->getQuery('modal') === '1') {
            $activity = $progressUpdate->activity ?? null;
            $locked   = (bool)$activity;
            // Pass upstream page into the modal so it can be preserved in ?back=
            $backUrl  = $upstreamAbs;

            $this->viewBuilder()->setLayout('ajax');
            $this->set(compact(
                'progressUpdate',
                'participants',
                'accounts',
                'activities',
                'activity',
                'locked',
                'backUrl'
            ));
            return $this->render('/element/edit_shift_note_modal');
        }

        if ($req->is(['patch','post','put'])) {
            $progressUpdate = $this->ProgressUpdates->patchEntity($progressUpdate, (array)$req->getData());

            if ($this->ProgressUpdates->save($progressUpdate)) {
                $this->Flash->success(__('The shift note has been saved.'));

                if ($isAjax) {
                    return $this->response->withType('application/json')
                        ->withStringBody(json_encode([
                            'success'  => true,
                            'redirect' => $viewAbs,
                        ], JSON_UNESCAPED_UNICODE));
                }

                return $this->redirect($viewAbs);
            }

            if ($isAjax) {
                return $this->response->withStatus(422)->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => __('The shift note could not be saved. Please, try again.'),
                        'errors'  => $progressUpdate->getErrors(),
                    ], JSON_UNESCAPED_UNICODE));
            }

            $this->Flash->error(__('The shift note could not be saved. Please, try again.'));
        }

        // Absolute fallback – never render edit.php; this endpoint is modal-only
        throw new \Cake\Http\Exception\InternalErrorException('Direct access to this endpoint is not allowed.');
    }



}
