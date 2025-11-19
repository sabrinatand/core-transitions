<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;

/**
 * ParticipantSupportWorkers Controller
 *
 * @property \App\Model\Table\ParticipantSupportWorkersTable $ParticipantSupportWorkers
 */
class ParticipantSupportWorkersController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();

//        // Unlock AJAX endpoints for FormProtection if present
//        if ($this->components()->has('FormProtection')) {
//            $this->FormProtection->setConfig('unlockedActions', [
//                'addLink', 'unlink', 'typeaheadSupportWorkers', 'supportWorkerOptions', 'participantOptions'
//            ]);
//        }
    }

    public function view($id = null)
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id, [
            'contain' => ['Participants', 'Accounts'], // table associations
        ]);

        $this->set(compact('participantSupportWorker'));
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        // Authorization is handled by your global ACL. Per-action Authorization is skipped for AJAX endpoints below.
    }

    /**
     * Participant cards with assigned Support Workers
     */
    public function index()
    {
        // ===== One-time flash from modal =====
        $flash = (string)$this->request->getQuery('flash', '');
        if ($flash === 'psw-assigned' || $flash === 'psw-removed') {
            $this->Flash->success(
                $flash === 'psw-assigned'
                    ? __('Support worker assigned successfully.')
                    : __('Support worker removed successfully.')
            );
            $q = $this->request->getQueryParams();
            unset($q['flash']);
            return $this->redirect(['action' => 'index', '?' => $q]);
        }

        // NEW: search
        $qText  = trim((string)$this->request->getQuery('q', ''));  // <<-- read q
        $status = (string)$this->request->getQuery('status', 'all'); // all|has-sw|no-sw
        $sort   = (string)$this->request->getQuery('sort', '');

        $Accounts = $this->fetchTable('Accounts');
        /** @var \App\Model\Table\ParticipantSupportWorkersTable $PSW */
        $PSW      = $this->ParticipantSupportWorkers;

        // ---- Base query: participants ----
        $query = $Accounts->find()
            ->select(['id','first_name','last_name','email','created'])
            ->where(['role' => 'participant']);

        // ----------- search by name/email (case-insensitive) -----------
        if ($qText !== '') {
            $like = '%' . mb_strtolower($qText) . '%';
            $query->andWhere([
                'OR' => [
                    'LOWER(Accounts.first_name) LIKE' => $like,
                    'LOWER(Accounts.last_name)  LIKE' => $like,
                    'LOWER(Accounts.email)      LIKE' => $like,
                    "LOWER(CONCAT(COALESCE(Accounts.first_name,''),' ',COALESCE(Accounts.last_name,''))) LIKE" => $like,
                ]
            ]);
        }

        // ---- Filter: has / no support workers (EXISTS subqueries) ----
        if ($status === 'has-sw') {
            $query->where(function ($exp) use ($PSW) {
                $sub = $PSW->find()
                    ->select(['ParticipantSupportWorkers.participant_id'])
                    ->where(['ParticipantSupportWorkers.participant_id = Accounts.id']);
                return $exp->exists($sub);
            });
        } elseif ($status === 'no-sw') {
            $query->where(function ($exp) use ($PSW) {
                $sub = $PSW->find()
                    ->select(['ParticipantSupportWorkers.participant_id'])
                    ->where(['ParticipantSupportWorkers.participant_id = Accounts.id']);
                return $exp->notExists($sub);
            });
        }

        // ---- Sorting ----
        switch ($sort) {
            case 'name_asc':
                $query->orderBy([
                    'Accounts.first_name' => 'ASC',
                    'Accounts.last_name'  => 'ASC',
                    'Accounts.id'         => 'ASC',
                ]);
                break;
            case 'name_desc':
                $query->orderBy([
                    'Accounts.first_name' => 'DESC',
                    'Accounts.last_name'  => 'DESC',
                    'Accounts.id'         => 'DESC',
                ]);
                break;
            case 'newest':
                $query->orderBy(['Accounts.created' => 'DESC', 'Accounts.id' => 'DESC']);
                break;
            case 'oldest':
                $query->orderBy(['Accounts.created' => 'ASC', 'Accounts.id' => 'ASC']);
                break;
            default:
                $query->orderBy(['Accounts.first_name' => 'ASC', 'Accounts.last_name' => 'ASC']);
                break;
        }

        // ---- Pagination ----
        $this->paginate = [
            'limit' => 12,
            'sortableFields' => ['first_name','last_name','email','created','id'],
        ];
        /** @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants */
        $participants = $this->paginate($query);

        // ---- Fetch links only for current page participants ----
        $pids = array_map(fn($p) => (int)$p->id, iterator_to_array($participants));
        if (!empty($pids)) {
            $links = $PSW->find()
                ->select([
                    'id'             => 'ParticipantSupportWorkers.id',
                    'participant_id' => 'ParticipantSupportWorkers.participant_id',
                    'account_id'     => 'ParticipantSupportWorkers.account_id',
                    'start_date'     => 'ParticipantSupportWorkers.start_date',
                    'end_date'       => 'ParticipantSupportWorkers.end_date',
                    'created'        => 'ParticipantSupportWorkers.created',
                    'modified'       => 'ParticipantSupportWorkers.modified',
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
                ->where(['ParticipantSupportWorkers.participant_id IN' => $pids])
                ->orderBy(['SW.first_name' => 'ASC', 'SW.last_name' => 'ASC'])
                ->enableHydration(false)
                ->all()
                ->toList();

            $byPid = [];
            foreach ($links as $r) {
                $pid = (int)$r['participant_id'];
                $byPid[$pid][] = [
                    'link_id'     => (int)$r['id'],
                    'account_id'  => (int)$r['account_id'],
                    'first_name'  => (string)$r['sw_first_name'],
                    'last_name'   => (string)$r['sw_last_name'],
                    'email'       => (string)$r['sw_email'],
                    'start_date'  => $r['start_date'],
                    'end_date'    => $r['end_date'],
                    'created'     => $r['created']  ?? null,
                    'modified'    => $r['modified'] ?? null,
                ];
            }
            foreach ($participants as $p) {
                $p->support_workers = $byPid[(int)$p->id] ?? [];
            }
        }

        // (opt) preserve q/status/sort in request like Guardian page does
        $this->setRequest($this->request->withQueryParams([
                'q' => $qText, 'status' => $status, 'sort' => $sort,
            ] + $this->request->getQueryParams()));

        // (opt) ajax layout to slim the payload for live-search swaps
        if ($this->request->is('ajax')) {
            $this->viewBuilder()->setLayout('ajax');
        }

        // ---- Preload SW list for combobox ----
        $allSupportWorkers = $Accounts->find()
            ->select(['id','first_name','last_name','email'])
            ->where(['role' => 'supportworker'])
            ->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])
            ->enableHydration(true)
            ->all()
            ->map(function ($sw) {
                $name  = trim(($sw->first_name ?? '') . ' ' . ($sw->last_name ?? ''));
                $label = $name !== '' ? $name : (string)$sw->email;
                return [
                    'id'    => (int)$sw->id,
                    'label' => $label . ' — ' . (string)$sw->email,
                    'email' => (string)$sw->email,
                ];
            })
            ->toList();

        $csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
        $this->set(compact('participants', 'allSupportWorkers', 'csrf', 'status', 'sort'));
    }



    /**
     * AJAX: add link (participant_id + account_id + start_date + end_date)
     */
    public function addLink()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $aid = (int)($this->request->getData('account_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);

        // Accept both start_date / end_date and startDate / endDate
        $start = trim((string)(
            $this->request->getData('start_date')
            ?? $this->request->getData('startDate')
            ?? ''
        ));
        $end = trim((string)(
            $this->request->getData('end_date')
            ?? $this->request->getData('endDate')
            ?? ''
        ));

        if ($aid <= 0 || $pid <= 0) {
            return $this->response->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Missing account or participant id.'),
                ]));
        }

        $link = $this->ParticipantSupportWorkers->newEmptyEntity();
        $data = ['account_id' => $aid, 'participant_id' => $pid];

        if ($start !== '') {
            $data['start_date'] = $start;
        }
        if ($end !== '') {
            $data['end_date'] = $end;
        }

        $link = $this->ParticipantSupportWorkers->patchEntity($link, $data);

        if (!$link->getErrors() && $this->ParticipantSupportWorkers->save($link)) {
            $Accounts = $this->fetchTable('Accounts');
            $sw = $Accounts->get($aid, ['fields' => ['id','first_name','last_name','email']]);

            return $this->response->withType('application/json')
                ->withStringBody(json_encode([
                    'ok' => true,
                    'link' => [
                        'id'         => (int)$link->id,
                        'account_id' => (int)$sw->id,
                        'first_name' => (string)($sw->first_name ?? ''),
                        'last_name'  => (string)($sw->last_name ?? ''),
                        'email'      => (string)($sw->email ?? ''),
                        'start_date' => $link->start_date ? $link->start_date->format('Y-m-d') : null,
                        'end_date'   => $link->end_date   ? $link->end_date->format('Y-m-d')   : null,
                    ],
                ]));
        }

        return $this->response->withType('application/json')
            ->withStatus(422)
            ->withStringBody(json_encode([
                'ok' => false,
                'message' => __('Failed to save link.'),
                'errors'  => $link->getErrors(),
            ]));
    }


    /**
     * AJAX: unlink by link id
     */
    public function unlink()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post','delete']);

        $id = (int)($this->request->getData('id') ?? 0);
        if ($id <= 0) {
            return $this->response->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode(['ok'=>false, 'message'=>__('Missing link id.')]));
        }

        $deleted = $this->ParticipantSupportWorkers->deleteAll(['id' => $id]);
        if ($deleted) {
            return $this->response->withType('application/json')
                ->withStringBody(json_encode(['ok' => true]));
        }

        return $this->response->withType('application/json')
            ->withStatus(500)
            ->withStringBody(json_encode(['ok'=>false, 'message'=>__('Failed to remove link (database error).')]));
    }

    /**
     * AJAX: typeahead support workers
     */
    public function typeaheadSupportWorkers()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);

        // Optional: participant_id so we can hide already-linked SWs in results
        $participantId = (int)$this->request->getQuery('participant_id', 0);
        $q             = trim((string)$this->request->getQuery('q', ''));
        $limit         = max(1, min(50, (int)$this->request->getQuery('limit', 25)));

        $Accounts = $this->fetchTable('Accounts');

        $query = $Accounts->find()
            ->select([
                'id'         => 'Accounts.id',
                'first_name' => 'Accounts.first_name',
                'last_name'  => 'Accounts.last_name',
                'email'      => 'Accounts.email',
            ])
            ->where(['Accounts.role' => 'supportworker']);

        // Filter only when q is provided; otherwise return a default page
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->andWhere([
                'OR' => [
                    'Accounts.first_name LIKE' => $like,
                    'Accounts.last_name LIKE'  => $like,
                    'Accounts.email LIKE'      => $like,
                    "CONCAT(Accounts.first_name,' ',Accounts.last_name) LIKE" => $like,
                ]
            ]);
        }

        // Exclude already-linked workers if participant_id was supplied
        if ($participantId > 0) {
            $PSW = $this->fetchTable('ParticipantSupportWorkers');
            $alreadyLinked = $PSW->find()
                ->select(['account_id'])
                ->where(['participant_id' => $participantId])
                ->enableHydration(false)
                ->all()
                ->extract('account_id')
                ->toList();

            if (!empty($alreadyLinked)) {
                $query->andWhere(['Accounts.id NOT IN' => $alreadyLinked]);
            }
        }

        $rows = $query
            ->distinct(['Accounts.id'])
            ->orderBy(['Accounts.first_name' => 'ASC', 'Accounts.last_name' => 'ASC'])
            ->limit($limit)
            ->enableHydration(false)
            ->all()
            ->toList();

        $items = array_map(function ($r) {
            $name  = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
            $label = $name !== '' ? $name : (string)$r['email'];
            return [
                'id'    => (int)$r['id'],
                'label' => $label . ' — ' . (string)($r['email'] ?? ''),
                'email' => (string)($r['email'] ?? ''),
            ];
        }, $rows);

        // De-dupe by id just in case
        $items = array_values(array_reduce($items, function ($acc, $it) {
            $acc[$it['id']] = $it; return $acc;
        }, []));

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['items' => $items]));
    }

    /**
     * Option endpoints kept (used elsewhere)
     */
    public function supportWorkerOptions($participantId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);
        $participantId = (int)$participantId;

        if ($participantId <= 0) {
            return $this->response->withType('application/json')->withStringBody(json_encode([]));
        }

        $includeId = (int)($this->request->getQuery('include_id') ?? 0);

        $all = $this->ParticipantSupportWorkers->Accounts
            ->find('list')
            ->where(['Accounts.role' => 'supportworker'])
            ->orderBy(['Accounts.first_name' => 'ASC'])
            ->toArray();

        $linkedIds = $this->ParticipantSupportWorkers->find()
            ->select(['account_id'])
            ->where(['participant_id' => $participantId])
            ->all()
            ->extract('account_id')
            ->toList();

        foreach ($linkedIds as $id) {
            if ($includeId > 0 && $id === $includeId) {
                continue;
            }
            unset($all[$id], $all[(string)$id]);
        }

        return $this->response->withType('application/json')->withStringBody(json_encode($all));
    }

    public function participantOptions($supportWorkerId = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);
        $supportWorkerId = (int)$supportWorkerId;

        if ($supportWorkerId <= 0) {
            return $this->response->withType('application/json')->withStringBody(json_encode([]));
        }

        $includeId = (int)($this->request->getQuery('include_id') ?? 0);

        $all = $this->ParticipantSupportWorkers->Participants
            ->find('list')
            ->orderBy(['Participants.first_name' => 'ASC'])
            ->toArray();

        $linkedIds = $this->ParticipantSupportWorkers->find()
            ->select(['participant_id'])
            ->where(['account_id' => $supportWorkerId])
            ->all()
            ->extract('participant_id')
            ->toList();

        foreach ($linkedIds as $id) {
            if ($includeId > 0 && $id === $includeId) {
                continue;
            }
            unset($all[$id], $all[(string)$id]);
        }

        return $this->response->withType('application/json')->withStringBody(json_encode($all));
    }
}
