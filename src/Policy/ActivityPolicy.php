<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Activity;
use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;
use Cake\ORM\TableRegistry;

/**
 * Activity authorization policy
 */
class ActivityPolicy
{
    protected AssignmentAccess $access;

    public function __construct()
    {
        $this->access = new AssignmentAccess();
    }

    private function roleOf(IdentityInterface $u): string
    {
        return strtolower((string)($u->get('role') ?? ''));
    }

    /**
     * 是否 on_hold
     */
    private function isOnHold(Activity $a): bool
    {
        return strtolower((string)$a->status) === 'on_hold';
    }

    /**
     * 所属目标是否已归档（优先用已 contain 的字段，否则做一次轻量查询）
     */
    private function isGoalArchived(Activity $a): bool
    {
        // 1) 如果 Activity 中已经带了 Goal 的归档位，直接用
        // - 常见映射：$a->ndis_goal?->is_archived 或 $a->goal?->is_archived
        foreach (['ndis_goal', 'goal'] as $prop) {
            $g = $a->get($prop);
            if ($g && isset($g->is_archived)) {
                return (int)$g->is_archived === 1;
            }
        }
        // 2) 如果有联表选择的别名字段（如 is_archived 或 ndis_goals__is_archived）
        foreach (['is_archived', 'ndis_goals__is_archived'] as $field) {
            if ($a->has($field)) {
                return (int)$a->get($field) === 1;
            }
        }
        // 3) 兜底：查一次 NdisGoals
        $goalId = (int)($a->goal_id ?? 0);
        if ($goalId <= 0) {
            return false;
        }
        $Goals = TableRegistry::getTableLocator()->get('NdisGoals');
        $row = $Goals->find()
            ->select(['is_archived'])
            ->where(['id' => $goalId])
            ->disableHydration()
            ->first();

        return (int)($row['is_archived'] ?? 0) === 1;
    }

    public function canView(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'participant') {
            return (int)$a->participant_id === (int)$u->get('id');
        }

        if ($role === 'supportworker') {
            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true; // 自己创建的
            }
            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        if ($role === 'guardian') {
            return $this->access->isGuardianOfByAccount(
                (int)$u->get('id'),
                (int)$a->participant_id
            );
        }

        return false;
    }

    public function canAdd(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            // SW 使用自己的账号创建；表规则已验证分配关系
            return (int)$a->account_id === (int)$u->get('id');
        }

        return false;
    }

    public function canEdit(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            // ★ 目标已归档且活动 on_hold ⇒ 只读，不可编辑
            if ($this->isOnHold($a) && $this->isGoalArchived($a)) {
                return false;
            }

            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true; // 自己创建的可改（除上面的 on_hold+archived 情况）
            }

            // 被分配到该参与者也可编辑（除上面的 on_hold+archived 情况）
            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        return false;
    }

    public function canDelete(IdentityInterface $u, Activity $a): bool
    {
        // 需求：目标归档且活动 on_hold 仍允许支持人员删除
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true; // 自己创建的可删
            }
            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        // 其他角色不可删
        return false;
    }

    /**
     * 列表查询范围
     */
    public function scopeIndex(IdentityInterface $u, $query, array $options)
    {
        $role = $this->roleOf($u);
        $id   = (int)$u->get('id');

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => $id]);
        }

        if ($role === 'supportworker') {
            $pids = $this->access->assignedParticipantIdsForTodayByAccount($id);
            return $query->where([
                'OR' => [
                    ['Activities.account_id' => $id],
                    !empty($pids) ? ['Activities.participant_id IN' => $pids] : ['1 = 0'],
                ]
            ]);
        }

        if ($role === 'guardian') {
            $pids = $this->access->guardianParticipantIdsByAccount($id);
            return !empty($pids)
                ? $query->where(['Activities.participant_id IN' => $pids])
                : $query->where(['1 = 0']);
        }

        return $query->where(['1 = 0']);
    }
}

