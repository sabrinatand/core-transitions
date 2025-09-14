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
        $role = strtolower((string)($identity?->get('role') ?? ''));

        $A = $this->fetchTable('Accounts');
        $Goals = $A->NdisGoals; // hasMany via participant_id

        $q = trim((string)$this->request->getQuery('q', ''));
        $goalFilter = (string)$this->request->getQuery('goal_filter', 'all');
        $sortOpt = (string)$this->request->getQuery('sort', '');

        $query = $A->find()
            ->enableAutoFields(true)
            ->where([$A->aliasField('role') => 'participant'])
            ->select([
                'goals_count' => $Goals->find()->func()->count('DISTINCT NdisGoals.id'),
            ])
            ->leftJoinWith('NdisGoals')
            ->groupBy([$A->aliasField('id')]);

        if ($role === 'guardian') {
            $accountId = (int)$identity->get('id');
            $ids = $this->fetchTable('GuardiansParticipants')
                ->find()
                ->select(['participant_id'])
                ->where(['account_id' => $accountId])
                ->enableHydration(false)
                ->all()
                ->extract('participant_id')
                ->toList();

            $query->where([$A->aliasField('id') . ' IN' => $ids ?: [0]]);
        }

        // 授权范围（保留其他角色的限制）
        $query = $this->Authorization->applyScope($query, 'index');

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_') . '%';

            $first = $A->aliasField('first_name');
            $last  = $A->aliasField('last_name');
            $full  = "TRIM(CONCAT(COALESCE($first, ''), ' ', COALESCE($last, '')))";

            $query->where([
                'OR' => [
                    "$first LIKE" => $like,
                    "$last LIKE"  => $like,
                    "$full LIKE"  => $like,
                ]
            ]);
        }

        if ($goalFilter === 'has-goals') {
            $query->having(['goals_count >' => 0]);
        } elseif ($goalFilter === 'no-goals') {
            $query->having(['goals_count' => 0]);
        }

        switch ($sortOpt) {
            case 'newest':
                $query->orderDesc($A->aliasField('created'));
                break;
            case 'oldest':
                $query->orderAsc($A->aliasField('created'));
                break;
            case 'name_desc':
                $query->orderDesc($A->aliasField('last_name'))
                    ->orderDesc($A->aliasField('first_name'));
                break;
            case 'name_asc':
                $query->orderAsc($A->aliasField('last_name'))
                    ->orderAsc($A->aliasField('first_name'));
                break;
            default:
                $query->orderAsc($A->aliasField('first_name'));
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
        $A = $this->fetchTable('Accounts');


        $participant = $A->find()
            ->where([$A->aliasField('id') => $id, $A->aliasField('role') => 'participant'])
            ->contain([
                'Activities',
                'Messages',
                'NdisGoals' => function ($q) {
                    return $q->where(['NdisGoals.is_archived' => false]);
                },
                'ParticipantRewards',
                'ParticipantSupportWorkers',
                'ProgressUpdates',
            ])
            ->firstOrFail();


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
        $account = $this->Accounts->newEmptyEntity();

        $fromParticipants = $this->request->getQuery('from') === 'participants';

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            if ($fromParticipants) {
                $data['role'] = 'participant';
            }

            $account = $this->Accounts->patchEntity($account, $data);

            if ($this->Accounts->save($account)) {
                $this->Flash->success(__('The account has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The account could not be saved. Please, try again.'));
        }

        $this->set(compact('account', 'fromParticipants'));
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
        $A = $this->fetchTable('Accounts');
        $participant = $A->get($id, contain: []);

        $this->Authorization->authorize($participant, 'edit');


        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['role'] = $data['role'] ?? 'participant';
            $participant = $A->patchEntity($participant, $data);
            if ($A->save($participant)) {
                $this->Flash->success(__('The participant has been saved.'));


                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant could not be saved. Please, try again.'));
        }
        $accounts = $A->find(type: 'list', limit: 200)->all();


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
        $A = $this->fetchTable('Accounts');
        $participant = $A->get($id);

        $this->Authorization->authorize($participant, 'delete');


        if ($A->delete($participant)) {
            $this->Flash->success(__('The participant has been deleted.'));
        } else {
            $this->Flash->error(__('The participant could not be deleted. Please, try again.'));
        }


        return $this->redirect(['action' => 'index']);
    }
}
