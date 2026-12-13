<div class="page-header"><h2>Cài đặt nghiệm thu</h2></div>
<form method="post" action="<?= $this->url->href('ApprovalController','saveSettings',['plugin'=>'UniTaskApproval','project_id'=>$project['id']]) ?>">
<?= $this->form->csrf() ?>
<?php foreach(['doing'=>'Cột Đang làm','pending'=>'Cột Chờ duyệt','done'=>'Cột Hoàn thành'] as $k=>$label): ?>
<?= $this->form->label($label,$k) ?><?= $this->form->select($k,[0=>'-- Chọn cột --']+$columns,$selected) ?>
<?php endforeach ?>
<p><label><input type="checkbox" name="required" value="1" <?= empty($config['required'])?'':'checked' ?>> Chỉ cho phép đóng task sau khi đã được duyệt</label></p>
<button class="btn btn-blue" type="submit">Lưu cấu hình</button></form>
