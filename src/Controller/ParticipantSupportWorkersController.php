<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * ParticipantSupportWorkers Controller
 *
 * @property \App\Model\Table\ParticipantSupportWorkersTable $ParticipantSupportWorkers
 */
class ParticipantSupportWorkersController extends AppController
{
    /**
     * Index method
     */
    public function index()
    {
        $query = $this->ParticipantSupportWorkers->find()
            ->contain(['Participants', 'Accounts'])
            ->orderBy(['ParticipantSupportWorkers.id' => 'ASC']);
        $participantSupportWorkers = $this->paginate($query);

        $this->set(compact('participantSupportWorkers'));
    }

    /**
     * View method
     */
    public function view($id = null)
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id, contain: [
            'Participants',
            'Accounts'
        ]);

        $this->set(compact('participantSupportWorker'));
    }

    /**
     * Add method
     */
    public function add()
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->newEmptyEntity();

        $participantId = (int)$this->request->getQuery('participant_id');

        if ($this->request->is('post')) {
            $participantSupportWorker = $this->ParticipantSupportWorkers->patchEntity(
                $participantSupportWorker,
                $this->request->getData()
            );

            if ($this->ParticipantSupportWorkers->save($participantSupportWorker)) {
                $this->Flash->success(__('The participant support worker link has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant support worker link could not be saved. Please, try again.'));
        }

        $participants = $this->ParticipantSupportWorkers->Participants
            ->find('list', [
                'keyField'   => 'id',
                'valueField' => function ($row) {
                    return trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                }
            ])
            ->where(['Participants.role' => 'participant'])
            ->orderBy(['Participants.first_name' => 'ASC'])
            ->toArray();

        $supportWorkers = $this->ParticipantSupportWorkers->SupportWorkers
            ->find('list', [
                'keyField'   => 'id',
                'valueField' => function ($row) {
                    return trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                }
            ])
            ->where(['SupportWorkers.role' => 'supportworker'])
            ->orderBy(['SupportWorkers.first_name' => 'ASC'])
            ->toArray();

        if ($participantId && array_key_exists($participantId, $participants)) {
            $participantSupportWorker->participant_id = $participantId;
        }

        $this->set(compact(
            'participantSupportWorker',
            'participants',
            'supportWorkers',
            'participantId'
        ));
    }

    /**
     * Edit method
     */
    public function edit($id = null)
    {
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $participantSupportWorker = $this->ParticipantSupportWorkers->patchEntity(
                $participantSupportWorker,
                $this->request->getData()
            );
            if ($this->ParticipantSupportWorkers->save($participantSupportWorker)) {
                $this->Flash->success(__('The participant support worker link has been saved.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The participant support worker link could not be saved. Please, try again.'));
        }

        $participants = $this->ParticipantSupportWorkers->Participants
            ->find('list', [
                'keyField'   => 'id',
                'valueField' => function ($row) {
                    return trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                }
            ])
            ->where(['Participants.role' => 'participant'])
            ->orderBy(['Participants.first_name' => 'ASC'])
            ->toArray();

        $supportWorkers = $this->ParticipantSupportWorkers->SupportWorkers
            ->find('list', [
                'keyField'   => 'id',
                'valueField' => function ($row) {
                    return trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
                }
            ])
            ->where(['SupportWorkers.role' => 'supportworker'])
            ->orderBy(['SupportWorkers.first_name' => 'ASC'])
            ->toArray();

        $this->set(compact('participantSupportWorker', 'participants', 'supportWorkers'));
    }



    /**
     * Delete method
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $participantSupportWorker = $this->ParticipantSupportWorkers->get($id);
        if ($this->ParticipantSupportWorkers->delete($participantSupportWorker)) {
            $this->Flash->success(__('The participant support worker link has been deleted.'));
        } else {
            $this->Flash->error(__('The participant support worker link could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Dashboard for support worker
     */
    public function dashboard()
    {
        $identity = $this->request->getAttribute('identity');
        $userAccountId = $identity?->get('id');

        if (!$userAccountId) {
            $this->Flash->error(__('Cannot determine logged-in support worker.'));
            return $this->redirect('/');
        }

        // Support worker account
        $supportWorker = $this->ParticipantSupportWorkers->Accounts
            ->find()
            ->where(['Accounts.id' => $userAccountId, 'Accounts.role' => 'supportworker'])
            ->firstOrFail();

        // Participants assigned to this support worker
        $assignedLinks = $this->ParticipantSupportWorkers->find()
            ->contain(['Participants'])
            ->where(['account_id' => $userAccountId])
            ->all();

        $assignedParticipants = [];
        foreach ($assignedLinks as $link) {
            if (!empty($link->participant)) {
                $assignedParticipants[] = $link->participant;
            }
        }

        $this->set(compact('supportWorker', 'assignedParticipants'));
    }

    /**
     * AJAX: Support Worker options for a participant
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

    /**
     * AJAX: Participant options for a support worker
     */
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
