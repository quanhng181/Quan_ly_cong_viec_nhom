<?php
/** Run with PHP 8.1+ and pdo_sqlite: php tests/report_smoke.php */
require dirname(__DIR__).'/vendor/autoload.php';

$fixture = tempnam(sys_get_temp_dir(), 'kanboard-report-test-');
try {
    $pdo = new PDO('sqlite:'.$fixture);
    $pdo->exec('CREATE TABLE tasks (id INTEGER, project_id INTEGER, title TEXT, owner_id INTEGER, score INTEGER, is_active INTEGER, date_creation INTEGER, date_due INTEGER, date_completed INTEGER)');
    $pdo->exec('CREATE TABLE users (id INTEGER, username TEXT, name TEXT)');
    $pdo->exec('CREATE TABLE project_has_users (project_id INTEGER, user_id INTEGER, role TEXT)');
    $pdo->exec("INSERT INTO users VALUES (1, 'an', 'An'), (2, 'binh', 'Bình')");
    $pdo->exec("INSERT INTO project_has_users VALUES (1, 1, 'project-member'), (1, 2, 'project-member')");
    $closed = strtotime('2026-12-08 12:00:00');
    $created = strtotime('2026-12-02 09:00:00');
    $due = strtotime('2026-12-07 09:00:00');
    $insert = $pdo->prepare('INSERT INTO tasks VALUES (?, 1, ?, ?, ?, ?, ?, ?, ?)');
    foreach (array(
        array(1, 'Việc A', 1, 3, 0, $created, 0, $closed),
        array(2, 'Việc B', 1, 2, 0, $created, 0, $closed),
        array(3, 'Việc C', 2, 4, 0, $created, 0, $closed),
        array(4, '=1+1', 2, 1, 1, $created, $due, 0),
    ) as $task) {
        $insert->execute($task);
    }
    $pdo = null;

    $container = new Pimple\Container;
    $container['db'] = new PicoDb\Database(array('driver' => 'sqlite', 'filename' => $fixture));
    $model = new Kanboard\Model\ProjectProgressReportModel($container);
    $report = $model->getReport(1, strtotime('2026-12-01'), strtotime('2026-12-09'), strtotime('2026-12-08 15:00:00'));
    foreach (array('total' => 4, 'closed' => 3, 'overdue' => 1, 'total_points' => 9) as $key => $expected) {
        if ($report[$key] !== $expected) {
            throw new RuntimeException($key.' expected '.$expected.', got '.$report[$key]);
        }
    }
    if ($report['members'][0]['points'] !== 5 || $report['members'][0]['share'] !== 55.56 ||
        $report['members'][1]['points'] !== 4 || $report['members'][1]['share'] !== 44.44) {
        throw new RuntimeException('Contribution score mismatch');
    }
    $rows = $model->getCsvRows(array('name' => '=formula'), $report);
    if ($rows[1][1] !== "'=formula") {
        throw new RuntimeException('CSV formula escaping failed');
    }
    echo "PASS: progress, contributions, overdue count and CSV escaping.\n";
} finally {
    unlink($fixture);
}
