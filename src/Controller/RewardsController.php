<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Rewards Controller
 *
 * @property \App\Model\Table\RewardsTable $Rewards
 */
class RewardsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Rewards->find()
            ->contain(['Milestones']);
        $rewards = $this->paginate($query);

        $this->set(compact('rewards'));
    }

    /**
     * View method
     *
     * @param string|null $id Reward id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $reward = $this->Rewards->get($id, contain: ['Milestones', 'ParticipantRewards']);
        $this->set(compact('reward'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $reward = $this->Rewards->newEmptyEntity();
        if ($this->request->is('post')) {
            $reward = $this->Rewards->patchEntity($reward, $this->request->getData());
            if ($this->Rewards->save($reward)) {
                $this->Flash->success(__('The reward has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The reward could not be saved. Please, try again.'));
        }
        $milestones = $this->Rewards->Milestones->find(type:'list', limit: 200)->all();
        $this->set(compact('reward', 'milestones'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Reward id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $reward = $this->Rewards->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $reward = $this->Rewards->patchEntity($reward, $this->request->getData());
            if ($this->Rewards->save($reward)) {
                $this->Flash->success(__('The reward has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The reward could not be saved. Please, try again.'));
        }
        $milestones = $this->Rewards->Milestones->find(
            type: 'list',
            options: ['limit' => 200]
        )->all();

        $this->set(compact('reward', 'milestones'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Reward id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $reward = $this->Rewards->get($id);
        if ($this->Rewards->delete($reward)) {
            $this->Flash->success(__('The reward has been deleted.'));
        } else {
            $this->Flash->error(__('The reward could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
