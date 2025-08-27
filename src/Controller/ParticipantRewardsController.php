<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * ParticipantRewards Controller
 *
 * @property \App\Model\Table\ParticipantRewardsTable $ParticipantRewards
 */
class ParticipantRewardsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->ParticipantRewards->find()
            ->contain(['Rewards', 'Participants']);
        $participantRewards = $this->paginate($query);

        $this->set(compact('participantRewards'));
    }

    /**
     * View method
     *
     * @param string|null $id Participant Reward id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $participantReward = $this->ParticipantRewards->get($id, contain: ['Rewards', 'Participants']);
        $this->set(compact('participantReward'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $participantReward = $this->ParticipantRewards->newEmptyEntity();
        if ($this->request->is('post')) {
            $participantReward = $this->ParticipantRewards->patchEntity($participantReward, $this->request->getData());
            if ($this->ParticipantRewards->save($participantReward)) {
                $this->Flash->success(__('The participant reward has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant reward could not be saved. Please, try again.'));
        }
        $rewards = $this->ParticipantRewards->Rewards->find(type:'list', limit: 200)->all();
        $participants = $this->ParticipantRewards->Participants->find(type:'list', limit: 200)->all();
        $this->set(compact('participantReward', 'rewards', 'participants'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Participant Reward id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $participantReward = $this->ParticipantRewards->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $participantReward = $this->ParticipantRewards->patchEntity($participantReward, $this->request->getData());
            if ($this->ParticipantRewards->save($participantReward)) {
                $this->Flash->success(__('The participant reward has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant reward could not be saved. Please, try again.'));
        }
        $rewards = $this->ParticipantRewards->Rewards->find(type:'list', limit: 200)->all();
        $participants = $this->ParticipantRewards->Participants->find(type:'list', limit: 200)->all();
        $this->set(compact('participantReward', 'rewards', 'participants'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Participant Reward id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $participantReward = $this->ParticipantRewards->get($id);
        if ($this->ParticipantRewards->delete($participantReward)) {
            $this->Flash->success(__('The participant reward has been deleted.'));
        } else {
            $this->Flash->error(__('The participant reward could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
