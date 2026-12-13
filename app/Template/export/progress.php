<?= $this->render('export/header', array('project' => $project, 'title' => $title)) ?>

<p class="alert alert-info">
    <?= t('Scores are based on tasks currently closed and assigned to a user, with completion dates in the selected period. Reassignment or reopening can change past scores.') ?>
</p>

<?php foreach ($errors as $error): ?>
    <p class="alert alert-error"><?= $this->text->e($error) ?></p>
<?php endforeach ?>

<form method="post" action="<?= $this->url->href('ExportController', $mode, array('project_id' => $project['id'])) ?>" autocomplete="off">
    <?= $this->form->csrf() ?>
    <?= $this->form->hidden('project_id', $values) ?>
    <?= $this->form->date(t('Start date'), 'from', $values) ?>
    <?= $this->form->date(t('End date'), 'to', $values) ?>
    <?= $this->form->checkbox('bom', t('Add a BOM at the beginning of the file (required for Microsoft Excel)'), 1, isset($values['bom']) && $values['bom'] == 1) ?>
    <div class="form-actions">
        <button type="submit" class="btn btn-blue" name="preview" value="1"><?= t('Preview report') ?></button>
        <button type="submit" class="btn" name="download" value="1"><?= t('Download progress CSV') ?></button>
    </div>
</form>

<?php if ($report !== null): ?>
    <h3><?= t('Project progress') ?></h3>
    <p><?= t('Reporting period') ?>: <?= date('Y-m-d', $report['from']) ?> – <?= date('Y-m-d', $report['to'] - 1) ?>;
       <?= t('Generated at') ?>: <?= date('Y-m-d H:i', $report['generated_at']) ?></p>
    <table class="table-striped">
        <thead><tr><th><?= t('Metric') ?></th><th><?= t('Value') ?></th></tr></thead>
        <tbody>
            <tr><td><?= t('Total tasks') ?></td><td><?= $report['total'] ?></td></tr>
            <tr><td><?= t('Completed tasks') ?></td><td><?= $report['closed'] ?></td></tr>
            <tr><td><?= t('Completion rate') ?></td><td><?= number_format($report['completion_rate'], 2, ',', ' ') ?>%</td></tr>
            <tr><td><?= t('Tasks created in period') ?></td><td><?= $report['created_in_period'] ?></td></tr>
            <tr><td><?= t('Tasks completed in period') ?></td><td><?= $report['completed_in_period'] ?></td></tr>
            <tr><td><?= t('Overdue open tasks') ?></td><td><?= $report['overdue'] ?></td></tr>
        </tbody>
    </table>

    <h3><?= t('Contribution scores') ?></h3>
    <?php if (empty($report['members'])): ?>
        <p class="alert alert-info"><?= t('No qualifying completed tasks in this period.') ?></p>
    <?php else: ?>
        <table class="table-striped">
            <thead><tr>
                <th><?= t('Member') ?></th>
                <th><?= t('Completed in period') ?></th>
                <th><?= t('Points') ?></th>
                <th><?= t('Contribution share') ?></th>
            </tr></thead>
            <tbody>
                <?php foreach ($report['members'] as $member): ?>
                    <tr>
                        <td><?= $this->text->e($member['name']) ?></td>
                        <td><?= $member['completed'] ?></td>
                        <td><?= $member['points'] ?></td>
                        <td><?= number_format($member['share'], 2, ',', ' ') ?>%</td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
<?php endif ?>
