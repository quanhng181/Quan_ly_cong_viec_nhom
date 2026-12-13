<?php
namespace Kanboard\Plugin\UniTaskApproval\Schema;
const VERSION = 1;
function version_1(\PDO $pdo) {
    // Original Kanboard limits metadata values to 255 characters.
    $pdo->exec('ALTER TABLE task_has_metadata MODIFY value MEDIUMTEXT NULL');
}
