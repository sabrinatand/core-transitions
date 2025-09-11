<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;
use App\Model\Table\GuardiansParticipantsTable;

/**
 * GuardiansParticipants Controller
 *
 * 管理 Guardian ⇆ Participant 关系
 */
class GuardiansParticipantsController extends AppController
{
    protected GuardiansParticipantsTable $GuardiansParticipants;

    public function initialize(): void
    {
        parent::initialize();
        $this->GuardiansParticipants = $this->fetchTable('GuardiansParticipants');
        $this->loadComponent('Flash');

        if ($this->components()->has('FormProtection')) {
            $this->FormProtection->setConfig('unlockedActions', ['addLink', 'unlink', 'typeaheadGuardians', 'typeaheadParticipants']);
        }
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);


        $isAjax = $this->request->is('ajax') || $this->request->accepts('application/json');
        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));


        if ($role !== 'admin') {
            if ($isAjax) {
                $this->response = $this->response->withType('application/json')->withStatus($identity ? 403 : 401);
                $this->set('ok', false);
                $this->set('message', $identity ? __('Admins only.') : __('Please login.'));
                $this->viewBuilder()->setOption('serialize', ['ok', 'message']);
                $event->stopPropagation();
                return;
            }


            $this->Flash->error(__('Admins only.'));
            $event->stopPropagation();
            $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
            return;
        }
    }



    public function index()
    {
        $Accounts = $this->fetchTable('Accounts');
        $GP = $this->fetchTable('GuardiansParticipants');


// 1) Load guardians first (kept as entities)
        $guardians = $Accounts->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'guardian'])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->enableHydration(true)
            ->all()
            ->indexBy('id') // id => Account entity
            ->toArray();


// 2) If we have guardians, fetch their links + participant Accounts in one go
        if ($guardians) {
            $guardianIds = array_keys($guardians);


            $links = $GP->find()
                ->select([
                    'account_id' => 'GuardiansParticipants.account_id',
                    'participant_id' => 'GuardiansParticipants.participant_id',
                    'relationship' => 'GuardiansParticipants.relationship',
                    'p_first_name' => 'P.first_name',
                    'p_last_name' => 'P.last_name',
                    'p_email' => 'P.email',
                ])
                ->join([
                    'P' => [
                        'table' => 'accounts',
                        'type' => 'INNER',
                        'conditions' => [
                            'P.id = GuardiansParticipants.participant_id',
                            'P.role' => 'participant',
                        ],
                    ],
                ])
                ->where(['GuardiansParticipants.account_id IN' => $guardianIds])
                ->orderBy(['P.first_name' => 'ASC', 'P.last_name' => 'ASC'])
                ->enableHydration(false)
                ->all()
                ->toList();


// Attach to a synthetic property for rendering, e.g. `$g->guardian_participants`
            foreach ($links as $row) {
                $gId = (int)$row['account_id'];
                if (!isset($guardians[$gId]->guardian_participants)) {
                    $guardians[$gId]->guardian_participants = [];
                }
                $guardians[$gId]->guardian_participants[] = [
                    'participant_id' => (int)$row['participant_id'],
                    'first_name' => (string)$row['p_first_name'],
                    'last_name' => (string)$row['p_last_name'],
                    'email' => (string)$row['p_email'],
                    'relationship' => (string)$row['relationship'],
                ];
            }
        }


// 3) Build the master dropdown of all participants for the UI picker
        $allParticipants = $Accounts->find()
            ->select(['id', 'first_name', 'last_name'])
            ->where(['role' => 'participant'])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->enableHydration(true)
            ->all()
            ->map(fn($p) => [
                'id' => (int)$p->id,
                'label' => trim((string)($p->first_name ?? '') . ' ' . (string)($p->last_name ?? '')),
            ])
            ->toList();


        $this->set(compact('guardians', 'allParticipants'));
    }

    /**
     * View
     */
    public function view($account_id = null, $participant_id = null)
    {
        $link = $this->GuardiansParticipants->get([
            'account_id' => (int)$account_id,
            'participant_id' => (int)$participant_id,
        ]);


// Fetch Accounts for display (no Participants table anymore)
        $Accounts = $this->fetchTable('Accounts');
        $guardian = $Accounts->get((int)$account_id, ['fields' => ['id', 'first_name', 'last_name', 'email']]);
        $participant = $Accounts->get((int)$participant_id, ['fields' => ['id', 'first_name', 'last_name', 'email']]);


        $this->set(compact('link', 'guardian', 'participant'));
    }

    /**
     * Add
     */
    public function add()
    {
        $link = $this->GuardiansParticipants->newEmptyEntity();


        $prefillAccountId = (int)($this->request->getQuery('account_id') ?? 0);
        $prefillParticipantId = (int)($this->request->getQuery('participant_id') ?? 0);


        if ($prefillAccountId) {
            $link->account_id = $prefillAccountId;
        }
        if ($prefillParticipantId) {
            $link->participant_id = $prefillParticipantId;
        }


        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $link = $this->GuardiansParticipants->patchEntity($link, [
                'account_id' => (int)($data['account_id'] ?? 0),
                'participant_id' => (int)($data['participant_id'] ?? 0),
                'relationship' => (string)($data['relationship'] ?? ''),
            ]);


            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link created.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('Unable to create link. Make sure you selected both records and that the link is not duplicated.'));
        }


        $this->set(compact('link', 'prefillAccountId', 'prefillParticipantId'));
    }

    /**
     * Edit
     */
    public function edit(int $account_id, int $participant_id)
    {
        $link = $this->GuardiansParticipants->get([
            'account_id' => $account_id,
            'participant_id' => $participant_id,
        ]);


        if ($this->request->is(['patch', 'post', 'put'])) {
            $link->setAccess('account_id', false);
            $link->setAccess('participant_id', false);


            $data = $this->request->getData() + [
                    'account_id' => $account_id,
                    'participant_id' => $participant_id,
                ];


            $link = $this->GuardiansParticipants->patchEntity($link, $data);


            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link updated.'));
                return $this->redirect(
                    $this->request->getQuery('redirect') ?: ['action' => 'view', $account_id, $participant_id]
                );
            }
            $this->Flash->error(__('Unable to update link.'));
        }


        [$accountOptions, $participantOptions] = $this->buildOptions();
        $this->set(compact('link', 'accountOptions', 'participantOptions'));
    }

    /**
     * Delete
     */
    public function delete($account_id = null, $participant_id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $link = $this->GuardiansParticipants->get([
            'account_id' => (int)$account_id,
            'participant_id' => (int)$participant_id,
        ]);


        if ($this->GuardiansParticipants->delete($link)) {
            $this->Flash->success(__('Link removed.'));
        } else {
            $this->Flash->error(__('Link could not be removed.'));
        }
        return $this->redirect($this->request->getQuery('redirect') ?: ['action' => 'index']);
    }

    /**
     * 下拉选项
     */
    private function buildOptions(): array
    {
        $Accounts = $this->fetchTable('Accounts');


        $a = $Accounts->find()
            ->select(['id', 'email'])
            ->where(['role' => 'guardian'])
            ->orderByAsc('email')
            ->all()
            ->combine('id', fn($x) => sprintf('%s (#%d)', (string)$x->email, (int)$x->id))
            ->toArray();


        $p = $Accounts->find()
            ->select(['id', 'first_name', 'last_name'])
            ->where(['role' => 'participant'])
            ->orderByAsc('first_name')
            ->orderByAsc('last_name')
            ->all()
            ->combine('id', fn($x) => sprintf('%s %s (#%d)', (string)$x->first_name, (string)$x->last_name, (int)$x->id))
            ->toArray();


        return [$a, $p];
    }

    /**
     * AJAX: addLink
     */
    public function addLink()
    {
        $this->request->allowMethod(['post']);


        $aid = (int)($this->request->getData('account_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);
        $rel = trim((string)($this->request->getData('relationship') ?? ''));


        if ($aid <= 0 || $pid <= 0) {
            return $this->response->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Missing account or participant id.'),
                ]));
        }


        if ($this->GuardiansParticipants->exists(['account_id' => $aid, 'participant_id' => $pid])) {
            return $this->response->withType('application/json')
                ->withStatus(409)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('This guardian is already linked to that participant.'),
                ]));
        }


        $link = $this->GuardiansParticipants->newEmptyEntity();
        $link = $this->GuardiansParticipants->patchEntity($link, [
            'account_id' => $aid,
            'participant_id' => $pid,
            'relationship' => $rel,
        ]);


        if ($link->getErrors()) {
            return $this->response->withType('application/json')
                ->withStatus(422)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Validation failed.'),
                    'errors' => $link->getErrors(),
                ]));
        }


        if ($this->GuardiansParticipants->save($link)) {
            $P = $this->fetchTable('Accounts');
            $p = $P->get($pid, ['fields' => ['id', 'first_name', 'last_name']]);
            return $this->response->withType('application/json')
                ->withStringBody(json_encode([
                    'ok' => true,
                    'participant' => [
                        'id' => (int)$p->id,
                        'name' => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')),
                    ],
                    'relationship' => $link->relationship,
                ]));
        }


        return $this->response->withType('application/json')
            ->withStatus(500)
            ->withStringBody(json_encode([
                'ok' => false,
                'message' => __('Failed to save link (database error).'),
            ]));
    }

    /**
     * AJAX: unlink
     */
    public function unlink()
    {
        $this->request->allowMethod(['post', 'delete']);
        $aid = (int)($this->request->getData('account_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);


        $deleted = $this->GuardiansParticipants->deleteAll([
            'account_id' => $aid,
            'participant_id' => $pid,
        ]);


        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['ok' => (bool)$deleted]));
    }
    /**
     * GET /guardians-participants/typeahead-guardians?q=...
     * Returns: { items: [{ id, label }] }
     */
    public function typeaheadGuardians()
    {
        $this->request->allowMethod(['get']);


// Admin-only, re-use your beforeFilter gate
        $q = trim((string)$this->request->getQuery('q', ''));
        if ($q === '') {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['items' => []]));
        }


        $A = $this->fetchTable('Accounts');
        $like = '%' . addcslashes($q, '%_') . '%';


        $rows = $A->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'guardian'])
            ->andWhere([
                'OR' => [
                    'first_name LIKE' => $like,
                    'last_name LIKE' => $like,
                    'email LIKE' => $like,
                    "CONCAT(first_name,' ',last_name) LIKE" => $like,
                ],
            ])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->limit(20)
            ->enableHydration(false)
            ->all()
            ->toList();


        $items = array_map(function ($r) {
            $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
            $label = $name !== '' ? $name : (string)$r['email'];
            return ['id' => (int)$r['id'], 'label' => $label . ' — ' . (string)$r['email']];
        }, $rows);


        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['items' => $items]));
    }
    /**
     * GET /guardians-participants/typeahead-participants?q=...
     * Returns: { items: [{ id, label }] }
     */
    public function typeaheadParticipants()
    {
        $this->request->allowMethod(['get']);


        $q = trim((string)$this->request->getQuery('q', ''));
        if ($q === '') {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['items' => []]));
        }


        $A = $this->fetchTable('Accounts');
        $like = '%' . addcslashes($q, '%_') . '%';


        $rows = $A->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'participant'])
            ->andWhere([
                'OR' => [
                    'first_name LIKE' => $like,
                    'last_name LIKE' => $like,
                    'email LIKE' => $like,
                    "CONCAT(first_name,' ',last_name) LIKE" => $like,
                ],
            ])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->limit(20)
            ->enableHydration(false)
            ->all()
            ->toList();


        $items = array_map(function ($r) {
            $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
            $label = $name !== '' ? $name : (string)$r['email'];
            return ['id' => (int)$r['id'], 'label' => $label . ' — ' . (string)$r['email']];
        }, $rows);


        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['items' => $items]));
    }
}
