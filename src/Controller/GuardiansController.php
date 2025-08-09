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
        $accounts = $this->Guardians->Accounts->find('list', limit: 200)->all();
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
        $accounts = $this->Guardians->Accounts->find('list', limit: 200)->all();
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
}
