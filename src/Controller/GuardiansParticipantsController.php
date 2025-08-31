<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Event\EventInterface;
use App\Model\Table\GuardiansParticipantsTable;

/**
 * GuardiansParticipants Controller
 *
 * @property \App\Model\Table\GuardiansParticipantsTable $GuardiansParticipants
 */
class GuardiansParticipantsController extends AppController
{
    protected GuardiansParticipantsTable $GuardiansParticipants;
    public function initialize(): void
    {
        parent::initialize();
        $this->GuardiansParticipants = $this->fetchTable('GuardiansParticipants');
        $this->loadComponent('Flash');

        // If FormProtection is enabled globally, unlock these AJAX endpoints.
        if ($this->components()->has('FormProtection')) {
            $this->FormProtection->setConfig('unlockedActions', ['addLink', 'unlink']);
        }
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // detect ajax/json
        $isAjax = $this->request->is('ajax') || $this->request->accepts('application/json');

        $identity = $this->request->getAttribute('identity');
        $role = strtolower((string)($identity?->get('role') ?? ''));

        if ($role !== 'admin') {
            if ($isAjax) {
                // respond with json, no redirect — your JS will show this message
                $this->response = $this->response->withType('application/json')
                    ->withStatus($identity ? 403 : 401);
                $this->set('ok', false);
                $this->set('message', $identity ? __('Admins only.') : __('Please login.'));
                $this->viewBuilder()->setOption('serialize', ['ok','message']);
                $event->stopPropagation();
                return;
            }

            // normal browser navigation: flash + redirect
            $this->Flash->error(__('Admins only.'));
            $event->stopPropagation();
            $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
            return;
        }
    }
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        // --- keep your search (q / in=both|guardian|participant) ---
        $q  = trim((string)$this->request->getQuery('q', ''));
        $in = strtolower((string)$this->request->getQuery('in', 'both')); // both|guardian|participant

        // Build a lightweight list of links for any UI that still uses it (unchanged logic,
        // but order participants first now, then guardians).
        $query = $this->GuardiansParticipants
            ->find()
            ->contain([
                'Guardians'    => fn($q) => $q->select(['id','name']),
                'Participants' => fn($q) => $q->select(['id','first_name','last_name']),
            ])
            ->leftJoinWith('Guardians')
            ->leftJoinWith('Participants')
            ->distinct(['GuardiansParticipants.guardian_id','GuardiansParticipants.participant_id'])
            ->orderByAsc('Participants.first_name')
            ->orderByAsc('Guardians.name');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';

            $parts = [];
            if ($in === 'both' || $in === 'guardian') {
                $parts[] = ['Guardians.name LIKE' => $like];
            }
            if ($in === 'both' || $in === 'participant') {
                $parts[] = ['Participants.first_name LIKE' => $like];
                $parts[] = ['Participants.last_name LIKE'  => $like];
                $parts[] = ["CONCAT(Participants.first_name, ' ', Participants.last_name) LIKE" => $like];
            }

            if ($parts) {
                $query->where(['OR' => $parts]);
            }
        }

        $links = $query->limit(500)->all();
        $this->set(compact('links', 'q', 'in'));

        // --- NEW: participant-centric dataset for the page cards ---
        $Participants = $this->fetchTable('Participants');

        $participants = $Participants->find()
            ->select(['Participants.id', 'Participants.first_name', 'Participants.last_name'])
            ->contain([
                'Guardians' => function ($q) {
                    /** @var \Cake\ORM\Query $q */
                    return $q->select([
                        'Guardians.id',
                        'Guardians.name',
                        // expose join-table column on _joinData
                        'GuardiansParticipants.relationship',
                    ])
                        ->orderAsc('Guardians.name');
                }
            ])
            ->orderByAsc('Participants.first_name')
            ->orderByAsc('Participants.last_name')
            ->all();

        // Preload all guardians once for the "Add Guardian" searchable dropdown
        $allGuardians = $this->fetchTable('Guardians')->find()
            ->select(['id','name'])
            ->orderByAsc('name')
            ->all()
            ->map(fn($g) => [
                'id'    => (int)$g->id,
                'label' => (string)$g->name,
            ])
            ->toList();

        $this->set(compact('participants', 'allGuardians'));
    }


    /**
     * View method
     *
     * @param string|null $id Guardians Participant id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($guardian_id = null, $participant_id = null)
    {
        $link = $this->GuardiansParticipants->get(
            ['guardian_id' => $guardian_id, 'participant_id' => $participant_id],
            contain: ['Guardians', 'Participants']
        );
        $this->set(compact('link'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $link = $this->GuardiansParticipants->newEmptyEntity();

        $prefillGuardianId    = (int)($this->request->getQuery('guardian_id') ?? 0);
        $prefillParticipantId = (int)($this->request->getQuery('participant_id') ?? 0);

        if ($prefillGuardianId)    { $link->guardian_id    = $prefillGuardianId; }
        if ($prefillParticipantId) { $link->participant_id = $prefillParticipantId; }

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            $link = $this->GuardiansParticipants->patchEntity($link, [
                'guardian_id'    => (int)($data['guardian_id'] ?? 0),
                'participant_id' => (int)($data['participant_id'] ?? 0),
                'relationship'   => (string)($data['relationship'] ?? ''),
            ]);

            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link created.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('Unable to create link. Make sure you selected both records and that the link is not duplicated.'));
        }

        $this->set(compact('link', 'prefillGuardianId', 'prefillParticipantId'));
    }

    public function typeaheadGuardians()
    {
        $this->request->allowMethod(['get']);
        $this->viewBuilder()->setClassName('Json');

        $q     = trim((string)$this->request->getQuery('q', ''));
        $limit = min((int)($this->request->getQuery('limit') ?? 20), 100);

        $query = $this->fetchTable('Guardians')->find()
            ->select(['id','name'])
            ->orderByAsc('name')
            ->limit($limit);

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query->where(['name LIKE' => $like]);
        }

        $items = $query->all()
            ->map(fn($g) => ['id' => (int)$g->id, 'label' => (string)$g->name])
            ->toList();

        $this->set(compact('items'));
        $this->viewBuilder()->setOption('serialize', ['items']);
    }




    /** JSON: search participants by first_name/last_name or "first last" */
    public function typeaheadParticipants()
    {
        $this->request->allowMethod(['get']);
        $this->viewBuilder()->setClassName('Json');

        $q          = trim((string)$this->request->getQuery('q', ''));
        $limit      = min((int)($this->request->getQuery('limit') ?? 20), 100);
        $guardianId = (int)($this->request->getQuery('guardian_id') ?? 0);

        $items = [];
        if ($q !== '') {
            $like  = '%' . addcslashes($q, '%_') . '%';

            $Participants = $this->fetchTable('Participants');
            $query = $Participants->find()
                ->select(['Participants.id','Participants.first_name','Participants.last_name'])
                ->where([
                    'OR' => [
                        ['Participants.first_name LIKE' => $like],
                        ['Participants.last_name LIKE'  => $like],
                        ["CONCAT(Participants.first_name,' ',Participants.last_name) LIKE" => $like],
                    ],
                ]);

            if ($guardianId > 0) {
                $linked = $this->GuardiansParticipants->find()
                    ->select(['participant_id'])
                    ->where(['guardian_id' => $guardianId]);
                $query->where(['Participants.id NOT IN' => $linked]);
            }

            $items = $query
                ->orderByAsc('Participants.first_name')
                ->orderByAsc('Participants.last_name')
                ->limit($limit)
                ->all()
                ->map(fn($p) => ['id' => (int)$p->id, 'label' => trim((string)$p->first_name . ' ' . (string)$p->last_name)])
                ->toList();
        }

        $this->set(compact('items'));
        $this->viewBuilder()->setOption('serialize', ['items']);
    }





    /**
     * Edit method
     *
     * @param string|null $id Guardians Participant id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(int $guardian_id, int $participant_id)
    {
        $link = $this->GuardiansParticipants->get([
            'guardian_id'    => $guardian_id,
            'participant_id' => $participant_id,
        ]);

        if ($this->request->is(['patch', 'post', 'put'])) {
            $link->setAccess('guardian_id', false);
            $link->setAccess('participant_id', false);

            $data = $this->request->getData() + [
                    'guardian_id'    => $guardian_id,
                    'participant_id' => $participant_id,
                ];

            $link = $this->GuardiansParticipants->patchEntity($link, $data);

            if ($this->GuardiansParticipants->save($link)) {
                $this->Flash->success(__('Link updated.'));
                return $this->redirect(
                    $this->request->getQuery('redirect') ?: ['action' => 'view', $guardian_id, $participant_id]
                );
            }
            $this->Flash->error(__('Unable to update link.'));
        }

        [$guardianOptions, $participantOptions] = $this->buildOptions();
        $this->set(compact('link', 'guardianOptions', 'participantOptions'));
    }


    /**
     * Delete method
     *
     * @param string|null $id Guardians Participant id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($guardian_id = null, $participant_id = null)
    {
        $this->request->allowMethod(['post','delete']);
        $link = $this->GuardiansParticipants->get(
            ['guardian_id' => $guardian_id, 'participant_id' => $participant_id]
        );

        if ($this->GuardiansParticipants->delete($link)) {
            $this->Flash->success(__('Link removed.'));
        } else {
            $this->Flash->error(__('Link could not be removed.'));
        }
        return $this->redirect($this->request->getQuery('redirect') ?: ['action' => 'index']);
    }


    private function buildOptions(): array
    {
        $g = $this->GuardiansParticipants->Guardians->find()
            ->select(['id','name'])->orderByAsc('name')->all()
            ->combine('id', fn($x) => sprintf('%s (#%d)', (string)$x->name, (int)$x->id))
            ->toArray();

        $p = $this->GuardiansParticipants->Participants->find()
            ->select(['id','first_name','last_name'])->orderByAsc('first_name')->all()
            ->combine('id', fn($x) => sprintf('%s %s (#%d)', (string)$x->first_name, (string)$x->last_name, (int)$x->id))
            ->toArray();

        return [$g, $p];
    }

    // POST /guardians-participants/add-link
    public function addLink()
    {
        \Cake\Log\Log::debug('addLink hit', ['request' => $this->request->getData()]);

        $this->request->allowMethod(['post']);

        $gid = (int)($this->request->getData('guardian_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);
        $rel = trim((string)($this->request->getData('relationship') ?? ''));

        // Basic input validation
        if ($gid <= 0 || $pid <= 0) {
            return $this->response->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Missing guardian or participant id.')
                ]));
        }

        // Existence checks
        $Guardians    = $this->fetchTable('Guardians');
        $Participants = $this->fetchTable('Participants');

        if (!$Guardians->exists(['id' => $gid])) {
            return $this->response->withType('application/json')
                ->withStatus(404)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Guardian not found (#{0}).', $gid),
                ]));
        }
        if (!$Participants->exists(['id' => $pid])) {
            return $this->response->withType('application/json')
                ->withStatus(404)
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('Participant not found (#{0}).', $pid),
                ]));
        }

        // Already linked?
        if ($this->GuardiansParticipants->exists(['guardian_id' => $gid, 'participant_id' => $pid])) {
            return $this->response->withType('application/json')
                ->withStatus(409) // Conflict
                ->withStringBody(json_encode([
                    'ok' => false,
                    'message' => __('This guardian is already linked to that participant.'),
                ]));
        }

        // Create the link
        $link = $this->GuardiansParticipants->newEmptyEntity();
        $link = $this->GuardiansParticipants->patchEntity($link, [
            'guardian_id'    => $gid,
            'participant_id' => $pid,
            'relationship'   => $rel,
        ]);

        if ($link->getErrors()) {
            return $this->response->withType('application/json')
                ->withStatus(422)
                ->withStringBody(json_encode([
                    'ok'      => false,
                    'message' => __('Validation failed.'),
                    'errors'  => $link->getErrors(),
                ]));
        }

        if ($this->GuardiansParticipants->save($link)) {
            $g = $Guardians->get($gid, ['fields' => ['id','name']]);
            $p = $Participants->get($pid, ['fields' => ['id','first_name','last_name']]);
            return $this->response->withType('application/json')
                ->withStringBody(json_encode([
                    'ok' => true,
                    'guardian' => [
                        'id'   => (int)$g->id,
                        'name' => (string)$g->name,
                    ],
                    'participant' => [
                        'id'   => (int)$p->id,
                        'name' => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')),
                    ],
                    'relationship' => $link->relationship,
                ]));
        }

        // Save failed without entity errors (DB constraint, etc.)
        return $this->response->withType('application/json')
            ->withStatus(500)
            ->withStringBody(json_encode([
                'ok' => false,
                'message' => __('Failed to save link (database error).'),
            ]));
    }



// POST/DELETE /guardians-participants/unlink
    public function unlink()
    {
        $this->request->allowMethod(['post','delete']);

        $gid = (int)($this->request->getData('guardian_id') ?? 0);
        $pid = (int)($this->request->getData('participant_id') ?? 0);

        $deleted = $this->GuardiansParticipants->deleteAll([
            'guardian_id'    => $gid,
            'participant_id' => $pid,
        ]);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode(['ok' => (bool)$deleted]));
    }

}
