<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Activities Controller
 *
 * @property \App\Model\Table\ActivitiesTable $Activities
 */
class ActivitiesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Activities->find()
            ->contain(['Goals', 'Milestones', 'SupportWorkers', 'Participants']);
        $activities = $this->paginate($query);

        $this->set(compact('activities'));
    }

    /**
     * View method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $activity = $this->Activities->get($id, contain: ['Goals', 'Milestones', 'SupportWorkers', 'Participants', 'Photos']);
        $this->set(compact('activity'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activity = $this->Activities->newEmptyEntity();

        $goalId = (int)$this->request->getQuery('goal_id');
        $contextGoal = null;

        if ($goalId) {
            $contextGoal = $this->Activities->Goals->find()
                ->contain(['Participants'])
                ->where(['Goals.id' => $goalId])
                ->first();
            if ($contextGoal) {
                $activity->goal_id        = $contextGoal->id;
                $activity->participant_id = $contextGoal->participant_id;
            }
        }

        $identity = $this->request->getAttribute('identity');
        if ($identity && $identity->get('role') === 'supportworker') {
            $SupportWorkers = $this->fetchTable('SupportWorkers');
            $sw = $SupportWorkers->find()
                ->where(['account_id' => $identity->get('id')])
                ->first();
            if ($sw) {
                $activity->support_worker_id = $sw->id;
            }
        }

        if ($this->request->is('post')) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());

            if ($contextGoal) {
                $activity->goal_id        = $contextGoal->id;
                $activity->participant_id = $contextGoal->participant_id;
            }

            if (isset($sw) && $sw) {
                $activity->support_worker_id = $sw->id;
            }

            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                if ($contextGoal) {
                    return $this->redirect(['controller' => 'NdisGoals', 'action' => 'view', $contextGoal->id]);
                }
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }

        $goals        = $contextGoal ? [] : $this->Activities->Goals->find('list', limit: 200)->all();
        $participants = $contextGoal ? [] : $this->Activities->Participants->find('list', limit: 200)->all();

        $milestones     = $this->Activities->Milestones->find('list', limit: 200)->all();
        $supportWorkers = $this->Activities->SupportWorkers->find('list', limit: 200)->all();

        $this->set(compact('activity', 'contextGoal', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }


    /**
     * Edit method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $activity = $this->Activities->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activity = $this->Activities->patchEntity($activity, $this->request->getData());
            if ($this->Activities->save($activity)) {
                $this->Flash->success(__('The activity has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity could not be saved. Please, try again.'));
        }
        $goals = $this->Activities->Goals->find('list', limit: 200)->all();
        $milestones = $this->Activities->Milestones->find('list', limit: 200)->all();
        $supportWorkers = $this->Activities->SupportWorkers->find('list', limit: 200)->all();
        $participants = $this->Activities->Participants->find('list', limit: 200)->all();
        $this->set(compact('activity', 'goals', 'milestones', 'supportWorkers', 'participants'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activity = $this->Activities->get($id);
        if ($this->Activities->delete($activity)) {
            $this->Flash->success(__('The activity has been deleted.'));
        } else {
            $this->Flash->error(__('The activity could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
