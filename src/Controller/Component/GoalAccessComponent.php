<?php
// file: src/Controller/Component/GoalAccessComponent.php
namespace App\Controller\Component;


use Cake\Controller\Component;
use Cake\Controller\ComponentRegistry;
use Cake\I18n\FrozenDate;


class GoalAccessComponent extends Component
{
    public function isAdmin($identity): bool
    {
        return strtolower((string)($identity?->get('role') ?? '')) === 'admin';
    }


    public function supportWorkerId($identity): ?int
    {
        if (!$identity) return null;
        $swId = $this->getController()->fetchTable('SupportWorkers')
            ->find()->select(['id'])->where(['account_id' => $identity->get('id')])->first()?->id;
        return $swId ? (int)$swId : null;
    }


    public function today(): FrozenDate
    {
        $controller = $this->getController();
        return method_exists($controller, 'todayMel') ? $controller->todayMel() : FrozenDate::today();
    }


    public function isAssignedToday(int $participantId, int $supportWorkerId): bool
    {
        $today = $this->today();
        return $this->getController()->fetchTable('ParticipantSupportWorkers')->exists([
            'participant_id' => $participantId,
            'support_worker_id' => $supportWorkerId,
            'start_date <=' => $today,
            'OR' => [
                ['end_date IS' => null],
                ['end_date >=' => $today],
            ],
        ]);
    }


    public function assignedParticipantIds($identity): array
    {
        $swId = $this->supportWorkerId($identity);
        if (!$swId) return [];


        $today = $this->today();
        $rows = $this->getController()->fetchTable('ParticipantSupportWorkers')->find()
            ->select(['participant_id'])
            ->where([
                'support_worker_id' => $swId,
                'start_date <=' => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ])->enableHydration(false)->all();


        return array_values(array_unique(array_map(fn($r) => (int)$r['participant_id'], $rows->toArray())));
    }
}
