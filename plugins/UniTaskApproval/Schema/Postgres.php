<?php
namespace Kanboard\Plugin\UniTaskApproval\Schema;
const VERSION = 1;
function version_1(\PDO $pdo) {
    $pdo->exec('ALTER TABLE task_has_metadata ALTER COLUMN value TYPE TEXT');
}
