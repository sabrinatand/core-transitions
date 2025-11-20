<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Guardians Controller
 *
 * @property \App\Model\Table\GuardiansTable $Guardians
 */
class GuardiansController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Guardians->find()
            ->contain(['Accounts']);
        $guardians = $this->paginate($query);

        $this->set(compact('guardians'));
    }

    /**
     * View method
     *
     * @param string|null $id Guardian id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $guardian = $this->Guardians->get($id, contain: ['Accounts']);
        $this->set(compact('guardian'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $guardian = $this->Guardians->newEmptyEntity();
        if ($this->request->is('post')) {
            $guardian = $this->Guardians->patchEntity($guardian, $this->request->getData());
            if ($this->Guardians->save($guardian)) {
                $this->Flash->success(__('The guardian has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The guardian could not be saved. Please, try again.'));
        }
        $accounts = $this->Guardians->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('guardian', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Guardian id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $guardian = $this->Guardians->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $guardian = $this->Guardians->patchEntity($guardian, $this->request->getData());
            if ($this->Guardians->save($guardian)) {
                $this->Flash->success(__('The guardian has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The guardian could not be saved. Please, try again.'));
        }
        $accounts = $this->Guardians->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('guardian', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Guardian id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $guardian = $this->Guardians->get($id);
        if ($this->Guardians->delete($guardian)) {
            $this->Flash->success(__('The guardian has been deleted.'));
        } else {
            $this->Flash->error(__('The guardian could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function dashboard()
    {
        $identity  = $this->request->getAttribute('identity');
        $accountId = $identity?->get('id'); // accounts.id

        if (!$accountId) {
            $this->Flash->error(__('You must be logged in.'));
            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }

        // Current guardian row (name lives here)
        $guardian = $this->Guardians->find()
            ->where(['account_id' => $accountId])
            ->first();

        if (!$guardian) {
            throw new RecordNotFoundException('Guardian profile not found for this account.');
        }

        $Participants = $this->fetchTable('Participants');
        $Goals        = $this->fetchTable('NdisGoals');
        $Milestones   = $this->fetchTable('Milestones');
        $Photos       = $this->fetchTable('Photos');

        /**
         * PARTICIPANT SET
         * Until you add a formal guardian↔participant link table,
         * we include any participant that appears in visible photos or has goals.
         * When you add the link, replace these two queries with a join on that table.
         */
        $pFromPhotos = $Participants->find()
            ->distinct(['Participants.id'])
            ->innerJoinWith('Activities.Photos', fn($q) => $q->where(['Photos.is_visible' => 1]))
            ->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ->enableAutoFields(false)
            ->all()
            ->toArray();

        $pFromGoals = $Participants->find()
            ->distinct(['Participants.id'])
            ->innerJoinWith('NdisGoals')
            ->select(['Participants.id','Participants.first_name','Participants.last_name'])
            ->enableAutoFields(false)
            ->all()
            ->toArray();

        $participantsMap = [];
        foreach (array_merge($pFromPhotos, $pFromGoals) as $p) {
            $participantsMap[$p->id] = $p; // de-dupe
        }
        $participantOptions = array_values($participantsMap);

        $participants = [];
        $participantIds = array_keys($participantsMap);

        if (!empty($participantIds)) {
            $participants = $Participants->find()
                ->where(['Participants.id IN' => $participantIds])
                ->contain([
                    'NdisGoals' => function ($q) {
                        return $q
                            ->contain([
                                'Activities' => function ($q2) {
                                    // we only need minimal fields for progress
                                    return $q2->select(['id', 'goal_id', 'status']);
                                }
                            ]);
                    },
                ])
                ->orderAsc('Participants.first_name')
                ->all();
        }


        // Selected participant (via ?participant_id=)
        $selectedParticipantId = (int)($this->request->getQuery('participant_id') ?? 0);
        if (!$selectedParticipantId && $participantOptions) {
            $selectedParticipantId = (int)$participantOptions[0]->id;
        }

        $selectedParticipant = null;
        $primaryGoal = null;
        $goalProgress = ['pct'=>0,'done'=>0,'total'=>0];

        if ($selectedParticipantId) {
            $selectedParticipant = $Participants->find()
                ->where(['id' => $selectedParticipantId])
                ->first();

            // Choose a “primary” goal (in_progress/planned/on_hold first, else latest completed)
            $primaryGoal = $Goals->find()
                ->where(['participant_id' => $selectedParticipantId])
                ->order([
                    "FIELD(status, 'in_progress','planned','on_hold','completed')" => 'ASC',
                    'created' => 'DESC',
                ])
                ->first();

            if ($primaryGoal) {
                $total = (int)$Milestones->find()->where(['goal_id' => $primaryGoal->id])->count();
                $done  = (int)$Milestones->find()->where(['goal_id' => $primaryGoal->id, 'is_completed' => 1])->count();
                $pct   = $primaryGoal->status === 'completed' ? 100 : ($total ? (int)round($done*100/$total) : 0);
                $goalProgress = compact('pct','done','total');
            }
        }

        // Photo album (visible only), filter by participant if chosen, optional search (?q=)
        $q = trim((string)$this->request->getQuery('q', ''));
        $albumQuery = $Photos->find()
            ->contain(['Activities' => ['Participants']])
            ->where(['Photos.is_visible' => 1])
            ->orderDesc('Photos.uploaded_at')
            ->limit(12);

        if ($selectedParticipantId) {
            $albumQuery->where(['Activities.participant_id' => $selectedParticipantId]);
        }
        if ($q !== '') {
            $albumQuery->where(['OR' => [
                'Photos.caption LIKE' => "%$q%",
                'Photos.file_path LIKE' => "%$q%",
            ]]);
        }

        $photoAlbum = $albumQuery->all();

        $this->set(compact(
            'guardian',
            'participants',
            'participantOptions',
            'selectedParticipantId',
            'selectedParticipant',
            'primaryGoal',
            'goalProgress',
            'photoAlbum',
            'q'
        ));
    }
}
