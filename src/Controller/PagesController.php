<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\View\Exception\MissingTemplateException;
use Cake\Event\EventInterface;

class PagesController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->addUnauthenticatedActions(['display', 'home']);
        if (method_exists($this->Authorization, 'skipAuthorization')) {
            $this->Authorization->skipAuthorization();
        }
    }

    public function display(string ...$path): ?Response
    {

        if (!$path) {
            return $this->redirect('/');
        }
        if (in_array('..', $path, true) || in_array('.', $path, true)) {
            throw new ForbiddenException();
        }

        $page = $path[0] ?? null;
        $subpage = $path[1] ?? null;
        $this->set(compact('page', 'subpage'));

        if ($page === 'home_admins') {
            $result = $this->Authentication->getResult();
            if (!$result || !$result->isValid()) {
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }

            $identity       = $this->Authentication->getIdentity();
            $Participants   = $this->fetchTable('Participants');
            $SupportWorkers = $this->fetchTable('SupportWorkers');

            $participantsActive = $Participants->find()
                ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
                ->count();

            $supportWorkersActive = $SupportWorkers->find()
                ->matching('Accounts', fn($q) => $q->where(['Accounts.is_active' => 1]))
                ->count();

            $Admins = $this->fetchTable('Admins');
            $admin  = $Admins->find()
                ->contain(['Accounts'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            $this->set(compact('admin', 'participantsActive', 'supportWorkersActive'));

            $this->viewBuilder()->setTemplatePath('Pages')->setTemplate('home_admins');
            return $this->render();
        }

        // ============ Participant Dashboard ============
        if ($page === 'home_participants') {
            $result = $this->Authentication->getResult();
            if (!$result || !$result->isValid()) {
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }
            $identity = $this->Authentication->getIdentity();

            $participant = $this->fetchTable('Participants')
                ->find()
                ->select(['id','first_name'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            if (!$participant) {
                $this->Flash->error(__('No participant profile is linked to this account.'));
                return $this->redirect('/');
            }

            $NdisGoals = $this->fetchTable('NdisGoals');


            $q = $NdisGoals->find('active');
            $func = $q->func();
            $completedExpr = $q->newExpr()->add(
                'SUM(CASE WHEN Milestones.is_completed = 1 THEN 1 ELSE 0 END)'
            );

            $goals = $q->select([
                'NdisGoals.id', 'NdisGoals.title', 'NdisGoals.description',
                'NdisGoals.status', 'NdisGoals.target_date', 'NdisGoals.difficulty',
                'total_milestones'     => $func->count('Milestones.id'),
                'completed_milestones' => $completedExpr,
            ])
                ->leftJoinWith('Milestones')
                ->where([
                    'NdisGoals.participant_id' => $participant->id,

                    'NdisGoals.status IN'      => ['planned','in_progress','on_hold'],
                ])
                ->groupBy('NdisGoals.id')
                ->orderBy([
                    'NdisGoals.created' => 'ASC',
                    'NdisGoals.id'      => 'ASC',
                ])
                ->limit(3)
                ->all();

            $Activities = $this->fetchTable('Activities');
            $A = $Activities->getAlias();

            $activities = $Activities->find()
                ->where([$A . '.participant_id' => $participant->id])
                ->contain([
                    'Goals' => fn($q) => $q->select(['id', 'title']),
                    'Milestones' => fn($q) => $q->select(['id', 'title']),
                ])
                ->orderByDesc($A . '.activity_date')
                ->orderByDesc($A . '.created')
                ->limit(5)
                ->all();


            $this->set(compact('participant', 'goals', 'activities'));
        }


        if ($page === 'home_guardians') {
            $identity = $this->request->getAttribute('identity');

            if (!$identity || strtolower((string)$identity->get('role')) !== 'guardian') {
                $this->Flash->error(__('You are not allowed to view that page.'));
                return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
            }

            $Guardians = $this->fetchTable('Guardians');
            $guardian = $Guardians->find()
                ->select(['id', 'name'])
                ->where(['account_id' => (int)$identity->get('id')])
                ->first();

            if (!$guardian) {
                $this->Flash->error(__('Guardian profile not found for this account.'));
                return $this->redirect(['controller' => 'Accounts', 'action' => 'logout']);
            }

            $GP = $this->fetchTable('GuardiansParticipants');
            $linkedIds = $GP->find()
                ->select(['participant_id'])
                ->where(['guardian_id' => $guardian->id]);

            $Participants = $this->fetchTable('Participants');
            $participants = $Participants->find()
                ->select(['id', 'first_name', 'last_name', 'date_of_birth'])
                ->where(['Participants.id IN' => $linkedIds])
                ->contain([
                    'NdisGoals' => function ($q) {
                        /** @var \Cake\ORM\Query $q */
                        return $q->find('active')
                            ->select(['id','participant_id','title','description','status','target_date'])
                            ->orderByAsc('NdisGoals.created');
                    },
                    'NdisGoals.Milestones' => function ($q) {
                        /** @var \Cake\ORM\Query $q */
                        return $q->select(['id','goal_id','is_completed']);
                    }
                ])
                ->orderByAsc('first_name')
                ->all();


            foreach ($participants as $p) {
                foreach ((array)$p->ndis_goals as $g) {
                    $total = count($g->milestones ?? []);
                    $done  = 0;
                    foreach ((array)$g->milestones as $m) {
                        if (!empty($m->is_completed)) { $done++; }
                    }
                    $g->set('total_milestones', $total);
                    $g->set('completed_milestones', $done);
                }
            }

            $participantOptions = [];
            foreach ($participants as $p) { $participantOptions[] = $p; }

            $requestedId = (int)($this->request->getQuery('participant_id') ?? 0);
            $ids = array_map(fn($p) => (int)$p->id, iterator_to_array($participants));
            $selectedParticipantId = in_array($requestedId, $ids, true)
                ? $requestedId
                : ($participants->count() ? (int)$participants->first()->id : null);

            $selectedParticipant = null;
            foreach ($participants as $p) {
                if ((int)$p->id === (int)$selectedParticipantId) { $selectedParticipant = $p; break; }
            }

            $activeStatuses = ['planned','in_progress','on_hold'];
            $primaryGoal = null;
            if ($selectedParticipant) {
                $active = array_values(array_filter((array)$selectedParticipant->ndis_goals,
                    fn($g) => in_array((string)$g->status, $activeStatuses, true)));
                if ($active) {
                    usort($active, function ($a, $b) {
                        $ta = $a->target_date ? strtotime((string)$a->target_date) : PHP_INT_MAX;
                        $tb = $b->target_date ? strtotime((string)$b->target_date) : PHP_INT_MAX;
                        return ($ta <=> $tb) ?: ($a->id <=> $b->id);
                    });
                    $primaryGoal = $active[0];
                } elseif (!empty($selectedParticipant->ndis_goals)) {
                    $primaryGoal = $selectedParticipant->ndis_goals[0];
                }
            }

            $goalProgress = ['pct'=>0,'done'=>0,'total'=>0];
            if ($primaryGoal) {
                $done  = (int)($primaryGoal->completed_milestones ?? 0);
                $total = (int)($primaryGoal->total_milestones ?? 0);
                $pct   = $total > 0 ? (int)round($done * 100 / $total) : 0;
                if ($primaryGoal->status === 'completed') { $pct = 100; }
                $goalProgress = ['pct'=>$pct,'done'=>$done,'total'=>$total];
            }

            $photoAlbum = [];
            $q = trim((string)($this->request->getQuery('q') ?? ''));

            if ($selectedParticipantId && $selectedParticipant) {
                $accId = (int)($selectedParticipant->account_id ?? 0);
                if ($accId) {
                    $Photos = $this->fetchTable('Photos');

                    $photoQ = $Photos->find()
                        ->select(['id', 'account_id', 'caption', 'created'])
                        ->where(['account_id' => $accId])
                        ->orderDesc('created');

                    if ($q !== '') {
                        $photoQ->where(['caption LIKE' => '%' . $q . '%']);
                    }

                    $photoAlbum = $photoQ->all();

                    foreach ($photoAlbum as $ph) {
                        $ph->set('uploaded_at', $ph->created ?? null);
                    }
                }
            }

            $this->set(compact(
                'guardian',
                'participants',
                'participantOptions',
                'selectedParticipant',
                'selectedParticipantId',
                'primaryGoal',
                'goalProgress',
                'photoAlbum',
                'q'
            ));
            return $this->render('home_guardians');
        }

        try {
            return $this->render(implode('/', $path));
        } catch (MissingTemplateException $exception) {
            if (Configure::read('debug')) {
                throw $exception;
            }
            throw new NotFoundException();
        }
    }

    public function home()
    {

        if (method_exists($this->Authorization, 'skipAuthorization')) {
            $this->Authorization->skipAuthorization();
        }

        $result = $this->Authentication->getResult();
        if (!$result || !$result->isValid()) {
            return $this->redirect(['controller' => 'Accounts', 'action' => 'login']);
        }
        $identity = $this->Authentication->getIdentity();
        $role = strtolower((string)($identity?->get('role') ?? 'public'));

        $map = [
            'admin'         => 'home_admins',
            'guardian'      => 'home_guardians',
            'participant'   => 'home_participants',
            'supportworker' => 'home_support_workers',
            'public'        => 'home',
        ];

        $template = $map[$role] ?? 'home';
        return $this->display($template);
    }
}
