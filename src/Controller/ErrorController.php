<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Event\EventInterface;


class ErrorController extends Controller
{
    public function initialize(): void
    {
        parent::initialize();
        $this->viewBuilder()->setLayout('error');
        $this->loadComponent('RequestHandler', ['enableBeforeRedirect' => false]);
    }

    public function beforeFilter(EventInterface $event): void
    {
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        $this->viewBuilder()->setTemplatePath('Error');
    }

/**
     * afterFilter callback.
     *
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event Event.
     * @return void
     */
    public function afterFilter(EventInterface $event): void
    {
    }
}
