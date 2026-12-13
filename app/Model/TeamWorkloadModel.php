
<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;

/**
 * Model thống kê tải công việc và hiệu suất nhóm
 */
class TeamWorkloadModel extends Base
{
    /**
     * Lấy thống kê công việc theo từng thành viên.
     *
     * Chỉ thống kê các dự án mà người dùng hiện tại được phép xem.
     */
    public function getWorkload($user_id, $project_id = 0, $member_id = 0)
    {
        // Lấy danh sách dự án được phép truy cập
        $projects = $this->projectUserRoleModel
            ->getActiveProjectsByUser($user_id);

        if (empty($projects)) {
            return array();
        }

        $projectIds = array_map('intval', array_keys($projects));

        // Nếu chọn dự án, kiểm tra dự án có thuộc quyền truy cập không
        if ((int) $project_id > 0) {
            if (!in_array((int) $project_id, $projectIds, true)) {
                return array();
            }

            $projectIds = array((int) $project_id);
        }

        // Tạo placeholder an toàn cho câu SQL IN
        $placeholders = array();
        $params = array();

        foreach ($projectIds as $index => $id) {
            $key = ':project_' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $now = time();
        $threeDaysLater = $now + (3 * 24 * 60 * 60);

        $sql = "
            SELECT
                u.id AS user_id,
                u.username,
                u.name,

                SUM(CASE
                    WHEN t.is_active = 1 THEN 1
                    ELSE 0
                END) AS open_tasks,

                SUM(CASE
                    WHEN t.is_active = 1
                    AND t.date_due > 0
                    AND t.date_due < :now_overdue
                    THEN 1 ELSE 0
                END) AS overdue_tasks,

                SUM(CASE
                    WHEN t.is_active = 1
                    AND t.date_due >= :now_due
                    AND t.date_due <= :three_days
                    THEN 1 ELSE 0
                END) AS upcoming_tasks,

                SUM(CASE
                    WHEN t.is_active = 0 THEN 1
                    ELSE 0
                END) AS completed_tasks,

                SUM(COALESCE(t.time_estimated, 0))
                    AS estimated_hours,

                SUM(COALESCE(t.time_spent, 0))
                    AS actual_hours

            FROM tasks t

            INNER JOIN users u
                ON u.id = t.owner_id

            WHERE t.project_id IN (" . implode(',', $placeholders) . ")
        ";

        $params[':now_overdue'] = $now;
        $params[':now_due'] = $now;
        $params[':three_days'] = $threeDaysLater;

        // Lọc theo thành viên nếu được chọn
        if ((int) $member_id > 0) {
            $sql .= " AND u.id = :member_id";
            $params[':member_id'] = (int) $member_id;
        }

        $sql .= "
            GROUP BY u.id, u.username, u.name
            ORDER BY u.name ASC, u.username ASC
        ";

        $statement = $this->db->getConnection()->prepare($sql);
        $statement->execute($params);

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        // Tính tỷ lệ hoàn thành
        foreach ($rows as &$row) {
            $open = (int) $row['open_tasks'];
            $completed = (int) $row['completed_tasks'];

            $total = $open + $completed;

            $row['completion_rate'] = $total > 0
                ? round(($completed / $total) * 100, 1)
                : 0;

            $row['open_tasks'] = $open;
            $row['overdue_tasks'] = (int) $row['overdue_tasks'];
            $row['upcoming_tasks'] = (int) $row['upcoming_tasks'];
            $row['completed_tasks'] = $completed;

            $row['estimated_hours'] = round(
                (float) $row['estimated_hours'], 2
            );

            $row['actual_hours'] = round(
                (float) $row['actual_hours'], 2
            );
        }

        unset($row);

        return $rows;
    }
}

