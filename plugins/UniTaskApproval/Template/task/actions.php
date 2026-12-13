<?php $state=$this->approval->state($task['id']); $labels=$this->approval->labels(); ?>
<section class="task-summary-container">
<h2>Nghiệm thu công việc</h2>
<p><strong>Trạng thái: <?= $this->text->e($labels[$state['status']]) ?></strong></p>
<?php if (!empty($state['reason'])): ?><p>Lý do: <?= $this->text->e($state['reason']) ?></p><?php endif ?>
<?php foreach (['submit'=>'Gửi duyệt','approve'=>'Duyệt','changes'=>'Yêu cầu làm lại'] as $action=>$label): ?>
<?php if ($this->approval->canAct($task,$action)): ?>
<form method="post" action="<?= $this->url->href('ApprovalController',$action==='changes'?'requestChanges':$action,['plugin'=>'UniTaskApproval','project_id'=>$task['project_id'],'task_id'=>$task['id']]) ?>">
<?= $this->form->csrf() ?>
<?php if ($action==='changes'): ?><label for="approval-reason">Lý do yêu cầu làm lại *</label><textarea id="approval-reason" name="reason" required maxlength="1000" rows="3"></textarea><?php endif ?>
<button class="btn <?= $action==='changes'?'':'btn-blue' ?>" type="submit"><?= $this->text->e($label) ?></button>
</form>
<?php endif ?>
<?php endforeach ?>
<?php if (!empty($state['history'])): ?>
<h3>Lịch sử nghiệm thu</h3><table><thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Kết quả</th><th>Lý do</th></tr></thead><tbody>
<?php foreach (array_reverse($state['history']) as $h): ?><tr><td><?= $this->text->e(date('d/m/Y H:i:s',$h['time'])) ?></td><td><?= $this->text->e($h['name']) ?> (#<?= (int)$h['user_id'] ?>)</td><td><?= $this->text->e($labels[$h['to']]) ?></td><td><?= $this->text->e($h['reason']) ?></td></tr><?php endforeach ?>
</tbody></table><?php endif ?>
</section>
