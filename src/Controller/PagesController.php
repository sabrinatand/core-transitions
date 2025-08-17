<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\View\Exception\MissingTemplateException;

/**
 * Static content controller
 *
 * This controller will render views from templates/Pages/
 *
 * @link https://book.cakephp.org/5/en/controllers/pages-controller.html
 */
class PagesController extends AppController
{
    /**
     * Displays a view
     *
     * @param string ...$path Path segments.
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException When a directory traversal attempt.
     * @throws \Cake\View\Exception\MissingTemplateException When the view file could not
     *   be found and in debug mode.
     * @throws \Cake\Http\Exception\NotFoundException When the view file could not
     *   be found and not in debug mode.
     * @throws \Cake\View\Exception\MissingTemplateException In debug mode.
     */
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

        if ($page === 'home_participants') {
            $identity = $this->request->getAttribute('identity');
            if (!$identity) {
                return $this->redirect('/login');
            }

            $participant = $this->fetchTable('Participants')
                ->find()->select(['id','first_name'])
                ->where(['account_id' => $identity->get('id')])
                ->first();

            if (!$participant) {
                $this->Flash->error(__('No participant profile is linked to this account.'));
                return $this->redirect('/');
            }

            $ndisGoals = $this->fetchTable('NdisGoals');
            $q = $ndisGoals->find();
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
                ->group('NdisGoals.id')
                ->order([
                    'NdisGoals.created' => 'ASC',
                    'NdisGoals.id'      => 'ASC',
                ])
                ->limit(3)
                ->all();

            $this->set(compact('participant','goals'));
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

}
