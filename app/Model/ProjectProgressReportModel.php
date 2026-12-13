<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Aggregate a project's current progress and completed work in a date range.
 * Scores use the current assignee and task complexity; they are not historical snapshots.
 */
class ProjectProgressReportModel extends Base
{
    public function getReport($projectId, $from, $toExclusive, $now = null)
    {
        $now = $now === null ? time() : $now;
        $tasks = $this->db->table(TaskModel::TABLE)->eq('project_id', $projectId)->asc('id')->findAll();
        $users = $this->db->table(UserModel::TABLE)->findAll();
        $projectMemberIds = array_fill_keys(
            $this->db->table(ProjectUserRoleModel::TABLE)->eq('project_id', $projectId)->findAllByColumn('user_id'),
            true
        );
        $members = array();

        foreach ($users as $user) {
            $members[(int) $user['id']] = array(
                'id' => (int) $user['id'],
                'name' => $user['name'] ?: $user['username'],
                'username' => $user['username'],
                'completed' => 0,
                'points' => 0,
                'share' => 0,
            );
        }

        $report = array(
            'from' => $from,
            'to' => $toExclusive,
            'generated_at' => $now,
            'total' => count($tasks),
            'closed' => 0,
            'completion_rate' => 0,
            'created_in_period' => 0,
            'completed_in_period' => 0,
            'overdue' => 0,
            'total_points' => 0,
            'members' => array(),
            'tasks' => array(),
        );

        foreach ($tasks as $task) {
            $isClosed = (int) $task['is_active'] === TaskModel::STATUS_CLOSED;
            $completedAt = (int) $task['date_completed'];
            $createdAt = (int) $task['date_creation'];
            $ownerId = (int) $task['owner_id'];
            $complexity = min(5, max(1, (int) $task['score']));
            $earned = 0;

            if ($isClosed) {
                ++$report['closed'];
            }
            if ($createdAt >= $from && $createdAt < $toExclusive) {
                ++$report['created_in_period'];
            }
            if ($isClosed && $completedAt >= $from && $completedAt < $toExclusive) {
                ++$report['completed_in_period'];
                if ($ownerId > 0 && isset($members[$ownerId])) {
                    $earned = $complexity;
                    ++$members[$ownerId]['completed'];
                    $members[$ownerId]['points'] += $earned;
                    $report['total_points'] += $earned;
                }
            }
            if (! $isClosed && (int) $task['date_due'] > 0 && (int) $task['date_due'] < $now) {
                ++$report['overdue'];
            }

            $task['complexity_for_report'] = $complexity;
            $task['points_earned'] = $earned;
            $task['assignee_for_report'] = isset($members[$ownerId]) ? $members[$ownerId]['name'] : '';
            $report['tasks'][] = $task;
        }

        $report['completion_rate'] = $report['total'] ? round($report['closed'] * 100 / $report['total'], 2) : 0;
        foreach ($members as $member) {
            if (isset($projectMemberIds[$member['id']]) || $member['points'] > 0) {
                $member['share'] = $report['total_points'] > 0 ? round($member['points'] * 100 / $report['total_points'], 2) : 0;
                $report['members'][] = $member;
            }
        }
        usort($report['members'], function ($a, $b) {
            return $b['points'] <=> $a['points'] ?: strcmp($a['name'], $b['name']);
        });

        return $report;
    }

    public function getCsvRows(array $project, array $report)
    {
        $rows = array(
            array('BÁO CÁO TIẾN ĐỘ DỰ ÁN'),
            array('Dự án', $this->csvSafe($project['name'])),
            array('Từ ngày', date('Y-m-d', $report['from'])),
            array('Đến ngày', date('Y-m-d', $report['to'] - 1)),
            array('Thời điểm xuất', date('Y-m-d H:i:s', $report['generated_at'])),
            array(),
            array('Chỉ tiêu', 'Giá trị'),
            array('Tổng công việc', $report['total']),
            array('Đã hoàn thành', $report['closed']),
            array('Tỷ lệ hoàn thành (%)', $report['completion_rate']),
            array('Tạo mới trong kỳ', $report['created_in_period']),
            array('Hoàn thành trong kỳ', $report['completed_in_period']),
            array('Đang quá hạn', $report['overdue']),
            array(),
            array('ĐÓNG GÓP THÀNH VIÊN'),
            array('Thành viên', 'Số việc hoàn thành trong kỳ', 'Điểm', 'Tỷ lệ (%)'),
        );

        foreach ($report['members'] as $member) {
            $rows[] = array($this->csvSafe($member['name']), $member['completed'], $member['points'], $member['share']);
        }

        $rows[] = array();
        $rows[] = array('DANH SÁCH CÔNG VIỆC');
        $rows[] = array('Mã', 'Tên', 'Người được giao', 'Trạng thái', 'Độ phức tạp', 'Ngày tạo', 'Hạn', 'Ngày hoàn thành', 'Điểm trong kỳ');
        foreach ($report['tasks'] as $task) {
            $rows[] = array(
                $task['id'],
                $this->csvSafe($task['title']),
                $this->csvSafe($task['assignee_for_report']),
                (int) $task['is_active'] === TaskModel::STATUS_CLOSED ? 'Đã hoàn thành' : 'Đang mở',
                $task['complexity_for_report'],
                $this->formatDate($task['date_creation']),
                $this->formatDate($task['date_due']),
                $this->formatDate($task['date_completed']),
                $task['points_earned'],
            );
        }

        return $rows;
    }

    private function formatDate($timestamp)
    {
        return (int) $timestamp > 0 ? date('Y-m-d', (int) $timestamp) : '';
    }

    private function csvSafe($value)
    {
        $value = (string) $value;
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
