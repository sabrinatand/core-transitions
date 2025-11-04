<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\GuardiansParticipantsTable;
use Cake\Event\EventInterface;

class GuardiansParticipantsController extends AppController
{
    protected GuardiansParticipantsTable $GuardiansParticipants;

    public function initialize(): void
    {
        parent::initialize();
        $this->GuardiansParticipants = $this->fetchTable('GuardiansParticipants');
        $this->loadComponent('Flash');
//      Disable FormProtection
//        if ($this->components()->has('FormProtection')) {
//            $this->FormProtection->setConfig('unlockedActions', [
//                'addLink', 'unlink', 'typeaheadGuardians', 'typeaheadParticipants'
//            ]);
//        }
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $isAjax   = $this->request->is('ajax') || $this->request->accepts('application/json');
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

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
        // === One-time flash coming from the modal (Activities-style) ===
        $flash = (string)$this->request->getQuery('flash', '');
        if ($flash === 'gp-assigned' || $flash === 'gp-removed') {
            $this->Flash->success($flash === 'gp-assigned'
                ? __('Guardian linked successfully.')
                : __('Guardian removed successfully.'));

            // Preserve other query params (page/state/etc.), drop only the flash flag
            $q = $this->request->getQueryParams();
            unset($q['flash']);

            return $this->redirect(['action' => 'index', '?' => $q]);
        }
        // === End flash handler ===

        $Accounts = $this->fetchTable('Accounts');
        $GP       = $this->fetchTable('GuardiansParticipants');

        // ----------- read filters -----------
        $qText  = trim((string)$this->request->getQuery('q', ''));
        $status = (string)$this->request->getQuery('status', 'all'); // all | has-guardians | no-guardians
        $sort   = (string)$this->request->getQuery('sort', '');      // name_asc | name_desc | newest | oldest | ''

        // ----------- base query: participants only -----------
        $query = $Accounts->find()
            ->select(['id', 'first_name', 'last_name', 'email', 'created'])
            ->where(['Accounts.role' => 'participant']);

        // ----------- search by name/email (case-insensitive) -----------
        if ($qText !== '') {
            $like = '%' . mb_strtolower($qText) . '%';
            $query->andWhere([
                'OR' => [
                    'LOWER(Accounts.first_name) LIKE' => $like,
                    'LOWER(Accounts.last_name)  LIKE' => $like,
                    'LOWER(Accounts.email)      LIKE' => $like,
                    // full name
                    "LOWER(CONCAT(COALESCE(Accounts.first_name,''),' ',COALESCE(Accounts.last_name,''))) LIKE" => $like,
                ],
            ]);
        }

        // ----------- status filter: has / no guardians -----------
        if ($status === 'has-guardians' || $status === 'no-guardians') {
            // Pull participant ids that have at least one guardian
            $idsWithGuardians = $GP->find()
                ->select(['pid' => 'participant_id'])
                ->distinct()
                ->enableHydration(false)
                ->all()
                ->extract('pid')
                ->toList();

            // Make sure we don't pass empty [] into IN/NOT IN
            $idsWithGuardians = array_map('intval', $idsWithGuardians);

            if ($status === 'has-guardians') {
                // If none, force 0 result
                if ($idsWithGuardians) {
                    $query->where(['Accounts.id IN' => $idsWithGuardians]);
                } else {
                    $query->where(['1 = 0']);
                }
            } else { // no-guardians
                if ($idsWithGuardians) {
                    $query->where(['Accounts.id NOT IN' => $idsWithGuardians]);
                } // else: keep all participants (since none has guardians)
            }
        }

        // ----------- sort -----------
        switch ($sort) {
            case 'name_asc':
                $query->orderBy(['Accounts.first_name' => 'ASC', 'Accounts.last_name' => 'ASC']);
                break;
            case 'name_desc':
                $query->orderBy(['Accounts.first_name' => 'DESC', 'Accounts.last_name' => 'DESC']);
                break;
            case 'newest':
                $query->orderBy(['Accounts.created' => 'DESC']);
                break;
            case 'oldest':
                $query->orderBy(['Accounts.created' => 'ASC']);
                break;
            default:
                $query->orderBy(['Accounts.first_name' => 'ASC', 'Accounts.last_name' => 'ASC']);
        }

        // ----------- paginate participants -----------
        $this->paginate = [
            'limit' => 24,
            'sortableFields' => ['first_name', 'last_name', 'created', 'email', 'id'],
        ];
        $participants = $this->paginate($query);

        // ----------- fill participant_guardians for current page items -----------
        if ($participants->count() > 0) {
            $participantIds = array_map(static fn($p) => (int)$p->id, $participants->toArray());

            // Join to guardians (accounts.role = guardian) to get names/emails
            $links = $GP->find()
                ->select([
                    'participant_id' => 'GuardiansParticipants.participant_id',
                    'account_id'     => 'GuardiansParticipants.account_id',
                    'relationship'   => 'GuardiansParticipants.relationship',
                    'g_first_name'   => 'G.first_name',
                    'g_last_name'    => 'G.last_name',
                    'g_email'        => 'G.email',
                ])
                ->join([
                    'G' => [
                        'table' => $Accounts->getTable(), // 'accounts'
                        'type'  => 'INNER',
                        'conditions' => [
                            'G.id = GuardiansParticipants.account_id',
                            'G.role' => 'guardian',
                        ],
                    ],
                ])
                ->where(['GuardiansParticipants.participant_id IN' => $participantIds])
                ->orderBy(['G.first_name' => 'ASC', 'G.last_name' => 'ASC'])
                ->enableHydration(false)
                ->all()
                ->toList();

            // Index current page participants by id for quick assignment
            $byId = [];
            foreach ($participants as $p) {
                $p->participant_guardians = []; // ensure property exists
                $byId[(int)$p->id] = $p;
            }
            foreach ($links as $row) {
                $pid = (int)$row['participant_id'];
                if (!isset($byId[$pid])) {
                    continue;
                }
                $byId[$pid]->participant_guardians[] = [
                    'guardian_id' => (int)$row['account_id'],
                    'first_name'  => (string)$row['g_first_name'],
                    'last_name'   => (string)$row['g_last_name'],
                    'email'       => (string)$row['g_email'],
                    'relationship' => (string)$row['relationship'],
                ];
            }
        }

        $allGuardians = $Accounts->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'guardian'])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->enableHydration(true)
            ->all()
            ->map(function ($g) {
                $name  = trim(($g->first_name ?? '') . ' ' . ($g->last_name ?? ''));
                $label = $name !== '' ? $name : (string)$g->email;

                return [
                    'id'    => (int)$g->id,
                    'label' => $label . ' — ' . (string)$g->email,
                ];
            })
            ->toList();

        $this->setRequest($this->request->withQueryParams([
                'q' => $qText, 'status' => $status, 'sort' => $sort,
            ] + $this->request->getQueryParams()));

        $this->set(compact('participants', 'allGuardians'));
    }

    public function view($account_id = null, $participant_id = null)
    {
        $link = $this->GuardiansParticipants->get([
            'account_id'     => (int)$account_id,
            'participant_id' => (int)$participant_id,
        ]);

        $Accounts    = $this->fetchTable('Accounts');
        $guardian    = $Accounts->get((int)$account_id, ['fields' => ['id', 'first_name', 'last_name', 'email']]);
        $participant = $Accounts->get((int)$participant_id, ['fields' => ['id', 'first_name', 'last_name', 'email']]);

        $this->set(compact('link', 'guardian', 'participant'));
    }

    public function add()
    {
        $link = $this->GuardiansParticipants->newEmptyEntity();

        $accountId     = (int)($this->request->getQuery('account_id') ?? 0);
        $participantId = (int)($this->request->getQuery('participant_id') ?? 0);
        $redirectUrl   = $this->request->getQuery('redirect') ?? $this->referer(['controller' => 'Accounts','action' => 'index'], true);

        $lockedGuardian    = null;
        $lockedParticipant = null;

        if ($accountId > 0) {
            $link->account_id = $accountId;
            $lockedGuardian = $this->fetchTable('Accounts')->find()
                ->select(['id','first_name','last_name','email'])
                ->where(['id' => $accountId, 'role' => 'guardian'])
                ->first();
        }
        if ($participantId > 0) {
            $link->participant_id = $participantId;
            $lockedParticipant = $this->fetchTable('Accounts')->find()
                ->select(['id','first_name','last_name','email'])
                ->where(['id' => $participantId, 'role' => 'participant'])
                ->first();
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $link = $this->GuardiansParticipants->patchEntity($link, [
                'account_id'     => (int)($data['account_id'] ?? 0),
                'participant_id' => (int)($data['participant_id'] ?? 0),
                'relationship'   => (string)($data['relationship'] ?? ''),
            ]);

            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link created.'));
                // 优先使用 redirect 参数，否则跳 participant view
                return $this->redirect($data['redirect'] ?? $redirectUrl ?? ['controller' => 'Accounts','action' => 'view',$link->participant_id]);
            }

            $this->Flash->error(__('Unable to create link. Make sure both records are valid and not duplicated.'));
        }

        $this->set(compact('link', 'lockedGuardian', 'lockedParticipant', 'redirectUrl'));
    }

    public function edit(int $account_id, int $participant_id)
    {
        $link = $this->GuardiansParticipants->get([
            'account_id'     => $account_id,
            'participant_id' => $participant_id,
        ]);

        $redirectUrl = $this->request->getQuery('redirect') ?? $this->referer(['controller' => 'Accounts','action' => 'view',$participant_id], true);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $link->setAccess('account_id', false);
            $link->setAccess('participant_id', false);

            $data = $this->request->getData() + [
                    'account_id'     => $account_id,
                    'participant_id' => $participant_id,
                ];

            $link = $this->GuardiansParticipants->patchEntity($link, $data);

            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link updated.'));

                return $this->redirect($data['redirect'] ?? $redirectUrl);
            }
            $this->Flash->error(__('Unable to update link.'));
        }

        [$accountOptions, $participantOptions] = $this->buildOptions();
        $this->set(compact('link', 'accountOptions', 'participantOptions', 'redirectUrl'));
    }

    public function delete($account_id = null, $participant_id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $link = $this->GuardiansParticipants->get([
            'account_id'     => (int)$account_id,
            'participant_id' => (int)$participant_id,
        ]);

        if ($this->GuardiansParticipants->delete($link)) {
            $this->Flash->success(__('Link removed.'));
        } else {
            $this->Flash->error(__('Link could not be removed.'));
        }

        return $this->redirect($this->request->getQuery('redirect') ?: ['action' => 'index']);
    }

    private function buildOptions(): array
    {
        $Accounts = $this->fetchTable('Accounts');

        $g = $Accounts->find()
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

        return [$g, $p];
    }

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
                    'ok'      => false,
                    'message' => __('Missing account or participant id.'),
                ]));
        }

        if ($this->GuardiansParticipants->exists(['account_id' => $aid, 'participant_id' => $pid])) {
            return $this->response->withType('application/json')
                ->withStatus(409)
                ->withStringBody(json_encode([
                    'ok'      => false,
                    'message' => __('This guardian is already linked to that participant.'),
                ]));
        }

        $link = $this->GuardiansParticipants->newEmptyEntity();
        $link = $this->GuardiansParticipants->patchEntity($link, [
            'account_id'     => $aid,
            'participant_id' => $pid,
            'relationship'   => $rel,
        ]);
        if ($link->getErrors()) {
            return $this->response->withType('application/json')
                ->withStatus(422)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'errors' => $link->getErrors(), // e.g. ['relationship' => ['_empty' => 'Relationship is required.']]
                ]));
        }

        if ($this->GuardiansParticipants->save($link)) {
            $Accounts = $this->fetchTable('Accounts');
            $p = $Accounts->get($pid, ['fields' => ['id', 'first_name', 'last_name']]);

            return $this->response->withType('application/json')
                ->withStringBody(json_encode([
                    'ok' => true,
                    'participant' => [
                        'id'   => (int)$p->id,
                        'name' => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')),
                    ],
                    'relationship' => $link->relationship,
                ]));
        }

        return $this->response->withType('application/json')
            ->withStatus(500)
            ->withStringBody(json_encode([
                'ok'      => false,
                'message' => __('Failed to save link (database error).'),
            ]));
    }

    public function unlink()
    {
        $this->request->allowMethod(['post', 'delete']);
        $aid = (int)($this->request->getData('account_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);

        $deleted = $this->GuardiansParticipants->deleteAll([
            'account_id'     => $aid,
            'participant_id' => $pid,
        ]);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['ok' => (bool)$deleted]));
    }

    public function typeaheadGuardians()
    {
        $this->request->allowMethod(['get']);

        $q = trim((string)$this->request->getQuery('q', ''));
        if ($q === '') {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['items' => []]));
        }

        $Accounts = $this->fetchTable('Accounts');
        $like     = '%' . addcslashes($q, '%_') . '%';

        $rows = $Accounts->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'guardian'])
            ->andWhere([
                'OR' => [
                    'first_name LIKE' => $like,
                    'last_name LIKE'  => $like,
                    'email LIKE'      => $like,
                    "CONCAT(first_name,' ',last_name) LIKE" => $like,
                ],
            ])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->limit(20)
            ->enableHydration(false)
            ->all()
            ->toList();

        $items = array_map(function ($r) {
            $name  = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
            $label = $name !== '' ? $name : (string)$r['email'];

            return ['id' => (int)$r['id'], 'label' => $label . ' — ' . (string)$r['email']];
        }, $rows);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['items' => $items]));
    }

    public function typeaheadParticipants()
    {
        $this->request->allowMethod(['get']);

        $q = trim((string)$this->request->getQuery('q', ''));
        if ($q === '') {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['items' => []]));
        }

        $Accounts = $this->fetchTable('Accounts');
        $like     = '%' . addcslashes($q, '%_') . '%';

        $rows = $Accounts->find()
            ->select(['id', 'first_name', 'last_name', 'email'])
            ->where(['role' => 'participant'])
            ->andWhere([
                'OR' => [
                    'first_name LIKE' => $like,
                    'last_name LIKE'  => $like,
                    'email LIKE'      => $like,
                    "CONCAT(first_name,' ',last_name) LIKE" => $like,
                ],
            ])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->limit(20)
            ->enableHydration(false)
            ->all()
            ->toList();

        $items = array_map(function ($r) {
            $name  = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
            $label = $name !== '' ? $name : (string)$r['email'];

            return ['id' => (int)$r['id'], 'label' => $label . ' — ' . (string)$r['email']];
        }, $rows);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['items' => $items]));
    }
}
