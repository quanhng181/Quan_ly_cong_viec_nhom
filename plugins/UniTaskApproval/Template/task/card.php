<?php $status=$this->approval->state($task['id'])['status']; $labels=$this->approval->labels(); ?>
<div class="task-board-category"><strong><?= $this->text->e($labels[$status]) ?></strong></div>
