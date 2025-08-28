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
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $role = strtolower((string)($this->request->getAttribute('identity')?->get('role') ?? ''));
        if ($role !== 'admin') {
            $this->Flash->error(__('Admins only.'));
            $this->redirect(['controller' => 'Pages', 'action' => 'display', 'home']);
            $this->request->allowMethod(['get']);
        }
    }
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $q  = trim((string)$this->request->getQuery('q', ''));
        $in = strtolower((string)$this->request->getQuery('in', 'both')); // both|guardian|participant

        $query = $this->GuardiansParticipants
            ->find()
            ->contain([
                'Guardians'    => fn($q) => $q->select(['id','name']),
                'Participants' => fn($q) => $q->select(['id','first_name','last_name']),
            ])
            ->leftJoinWith('Guardians')
            ->leftJoinWith('Participants')
            ->distinct(['GuardiansParticipants.guardian_id','GuardiansParticipants.participant_id'])
            ->orderbyAsc('Guardians.name')
            ->orderbyAsc('Participants.first_name');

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

        $Guardians = $this->fetchTable('Guardians');

        $guardians = $Guardians->find()
            ->select(['Guardians.id', 'Guardians.name'])
            ->contain([
                'Participants' => function ($q) {
                    /** @var \Cake\ORM\Query $q */
                    return $q->select([
                        'Participants.id',
                        'Participants.first_name',
                        'Participants.last_name',
                        // include the join table column explicitly
                        'GuardiansParticipants.relationship',
                    ])
                        ->orderAsc('Participants.first_name');
                }
            ])
            ->orderAsc('Guardians.name')
            ->all();

        $this->set(compact('guardians'));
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

        $items = [];
        if ($q !== '') {
            $like  = '%' . addcslashes($q, '%_') . '%';
            $items = $this->fetchTable('Guardians')->find()
                ->select(['id', 'name'])
                ->where(['name LIKE' => $like])
                ->orderByAsc('name')
                ->limit($limit)
                ->all()
                ->map(fn($g) => ['id' => (int)$g->id, 'label' => (string)$g->name])
                ->toList();
        }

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
                ->select(['id', 'first_name', 'last_name'])
                ->where([
                    'OR' => [
                        ['first_name LIKE' => $like],
                        ['last_name LIKE'  => $like],
                        ["CONCAT(first_name,' ',last_name) LIKE" => $like],
                    ],
                ])
                ->orderByAsc('first_name')->orderByAsc('last_name')
                ->limit($limit)
                ->all()
                ->map(fn($p) => [
                    'id'    => (int)$p->id,
                    'label' => trim((string)$p->first_name . ' ' . (string)$p->last_name),
                ])
                ->toList();

            if ($guardianId > 0) {
                $linked = $this->GuardiansParticipants->find()
                    ->select(['participant_id'])
                    ->where(['guardian_id' => $guardianId]);
                $query->where(['Participants.id NOT IN' => $linked]);
            }

            $items = $query->all()->map(fn($p) => [
                'id'    => (int)$p->id,
                'label' => trim((string)$p->first_name . ' ' . (string)$p->last_name),
            ])->toList();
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
        $this->request->allowMethod(['post']);

        $data = $this->request->getData();
        $link = $this->GuardiansParticipants->newEmptyEntity();
        $link = $this->GuardiansParticipants->patchEntity($link, [
            'guardian_id'     => (int)($data['guardian_id'] ?? 0),
            'participant_id'  => (int)($data['participant_id'] ?? 0),
            'relationship'    => trim((string)($data['relationship'] ?? '')),
        ]);

        if ($this->GuardiansParticipants->save($link)) {
            $p = $this->GuardiansParticipants->Participants->get($link->participant_id, [
                'fields' => ['id','first_name','last_name']
            ]);
            $payload = [
                'ok' => true,
                'participant' => [
                    'id'   => (int)$p->id,
                    'name' => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')),
                ],
                'relationship' => $link->relationship,
            ];
            return $this->response->withType('application/json')
                ->withStringBody(json_encode($payload));
        }

        return $this->response->withType('application/json')
            ->withStatus(422)
            ->withStringBody(json_encode(['ok' => false, 'errors' => $link->getErrors()]));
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
