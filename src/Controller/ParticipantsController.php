<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Participants Controller
 *
 * @property \App\Model\Table\ParticipantsTable $Participants
 */
class ParticipantsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $identity = $this->request->getAttribute('identity');
        $role     = strtolower((string)($identity?->get('role') ?? ''));

        $P     = $this->Participants;
        $Goals = $P->NdisGoals;

        $q          = trim((string)$this->request->getQuery('q', ''));
        $goalFilter = (string)$this->request->getQuery('goal_filter', 'all'); // all|has-goals|no-goals
        $sortOpt    = (string)$this->request->getQuery('sort', '');           // ''|newest|oldest|name_asc|name_desc

        $query = $P->find()
            ->enableAutoFields(true)
            ->contain([
                'Accounts' => function ($q) {
                    return $q->select(['Accounts.id', 'Accounts.email']);
                }
            ])
            ->select([
                'goals_count' => $Goals->find()->func()->count('DISTINCT NdisGoals.id'),
            ])
            ->leftJoinWith('NdisGoals')
            ->groupBy([$P->aliasField('id')]); // group by participant

        $query = $this->Authorization->applyScope($query, 'index');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';
            $query
                ->leftJoinWith('Accounts') // only to allow Accounts.email in WHERE
                ->where([
                    'OR' => [
                        $P->aliasField('first_name') . ' LIKE' => $like,
                        $P->aliasField('last_name')  . ' LIKE' => $like,
                        "CONCAT({$P->aliasField('first_name')},' ',{$P->aliasField('last_name')}) LIKE" => $like,
                        'Accounts.email LIKE' => $like,
                    ]
                ]);
        }

        if ($goalFilter === 'has-goals') {
            $query->having(['goals_count >' => 0]);
        } elseif ($goalFilter === 'no-goals') {
            $query->having(['goals_count' => 0]);
        }

        switch ($sortOpt) {
            case 'newest':    $query->orderByDesc($P->aliasField('created')); break;
            case 'oldest':    $query->orderByAsc($P->aliasField('created'));  break;
            case 'name_desc': $query->orderByDesc($P->aliasField('last_name'))->orderDesc($P->aliasField('first_name')); break;
            case 'name_asc':  $query->orderByAsc($P->aliasField('last_name'))->orderAsc($P->aliasField('first_name'));   break;
            default:          $query->orderByAsc($P->aliasField('first_name'));
        }

        $participants = $this->paginate($query);
        $this->set(compact('participants', 'q', 'goalFilter', 'sortOpt'));
    }


    /**
     * View method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $participant = $this->Participants->find()
            ->where(['Participants.id' => $id])
            ->contain([
                'Accounts',
                'Activities',
                'Messages',
                'NdisGoals' => function ($q) {
                    return $q->where(['NdisGoals.is_archived' => false]);
                },
                'ParticipantRewards',
                'ParticipantSupportWorkers',
                'ProgressUpdates'
            ])
            ->firstOrFail();

        // Entity authorization: view
        $this->Authorization->authorize($participant, 'view');

        $this->set(compact('participant'));

        if ($this->request->is('ajax') || $this->request->getQuery('modal')) {
            $this->viewBuilder()->disableAutoLayout();
            return $this->render('/element/participant_modal');
        }
    }


    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $participant = $this->Participants->newEmptyEntity();

        // Entity authorization: add
        $this->Authorization->authorize($participant, 'add');

        if ($this->request->is('post')) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find(type:'list', limit: 200)->all();
        $this->set(compact('participant', 'accounts'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $participant = $this->Participants->get($id, contain: []);

        // Entity authorization: edit
        $this->Authorization->authorize($participant, 'edit');

        if ($this->request->is(['patch', 'post', 'put'])) {
            $participant = $this->Participants->patchEntity($participant, $this->request->getData());
            if ($this->Participants->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $this->Participants->Accounts->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('participant', 'accounts'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Participant id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $participant = $this->Participants->get($id);

        // Entity authorization: delete
        $this->Authorization->authorize($participant, 'delete');

        if ($this->Participants->delete($participant)) {
            $this->Flash->success(__('The participant has been deleted.'));
        } else {
            $this->Flash->error(__('The participant could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
