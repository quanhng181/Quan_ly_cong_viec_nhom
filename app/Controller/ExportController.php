<?php

namespace Kanboard\Controller;

/**
 * Export Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 */
class ExportController extends BaseController
{
    /** Show contribution scores for completed tasks in a date range. */
    public function contributions()
    {
        $this->progressReport('contributions');
    }

    /** Preview and download the project progress report. */
    public function progress()
    {
        $this->progressReport('progress');
    }

    private function progressReport($mode)
    {
        $project = $this->getProject();
        $values = array(
            'project_id' => $project['id'],
            'from' => date('Y-m-01'),
            'to' => date('Y-m-d'),
        );
        $errors = array();
        $report = null;

        if ($this->request->isPost()) {
            $this->checkCSRFForm();
            $values['from'] = trim((string) $this->request->getRawValue('from'));
            $values['to'] = trim((string) $this->request->getRawValue('to'));
        }

        $fromTimestamp = $this->dateParser->getTimestamp($values['from']);
        $toTimestamp = $this->dateParser->getTimestamp($values['to']);
        if ($fromTimestamp <= 0 || $toTimestamp <= 0) {
            $errors[] = t('Please enter valid report dates.');
        } else {
            $from = strtotime(date('Y-m-d', $fromTimestamp));
            $toExclusive = strtotime('+1 day', strtotime(date('Y-m-d', $toTimestamp)));
            if ($from >= $toExclusive) {
                $errors[] = t('The start date must not be later than the end date.');
            } else {
                $report = $this->projectProgressReportModel->getReport($project['id'], $from, $toExclusive);
                if ($this->request->isPost() && $this->request->getRawValue('download') === '1') {
                    $this->response->withFileDownload('tien-do-du-an-'.$project['id'].'-'.date('Y-m-d').'.csv');
                    $this->response->csv($this->projectProgressReportModel->getCsvRows($project, $report), $this->request->getRawValue('bom') === '1');
                    return;
                }
            }
        }

        $this->response->html($this->helper->layout->app('export/progress', array(
            'values' => $values,
            'errors' => $errors,
            'project' => $project,
            'report' => $report,
            'mode' => $mode,
            'title' => $mode === 'contributions' ? t('Contribution scores') : t('Project progress report'),
        )));
    }

    /**
     * Common export method
     *
     * @access private
     * @param  string $model
     * @param  string $method
     * @param  string $filename
     * @param  string $action
     * @param  string $page_title
     * @throws \Kanboard\Core\Controller\PageNotFoundException
     */
    private function common($model, $method, $filename, $action, $page_title)
    {
        $project = $this->getProject();

        if ($this->request->isPost()) {
            $from = $this->request->getRawValue('from');
            $to = $this->request->getRawValue('to');

            if ($from && $to) {
                $data = $this->$model->$method($project['id'], $from, $to);
                $this->response->withFileDownload($filename.'.csv');
                $this->response->csv($data, $this->request->getRawValue('bom') === '1');
            }
        } else {
            $this->response->html($this->template->render('export/'.$action, array(
                'values'  => array(
                    'project_id' => $project['id'],
                    'from'       => '',
                    'to'         => '',
                ),
                'errors'  => array(),
                'project' => $project,
                'title'   => $page_title,
            )));
        }
    }

    /**
     * Task export
     *
     * @access public
     */
    public function tasks()
    {
        $this->common('taskExport', 'export', t('Tasks'), 'tasks', t('Tasks Export'));
    }

    /**
     * Subtask export
     *
     * @access public
     */
    public function subtasks()
    {
        $this->common('subtaskExport', 'export', t('Subtasks'), 'subtasks', t('Subtasks Export'));
    }

    /**
     * Daily project summary export
     *
     * @access public
     */
    public function summary()
    {
        $project = $this->getProject();

        if ($this->request->isPost()) {
            $from = $this->request->getRawValue('from');
            $to = $this->request->getRawValue('to');

            if ($from && $to) {
                $from = $this->dateParser->getIsoDate($from);
                $to = $this->dateParser->getIsoDate($to);
                $data = $this->projectDailyColumnStatsModel->getAggregatedMetrics($project['id'], $from, $to);
                $this->response->withFileDownload(t('Summary').'.csv');
                $this->response->csv($data, $this->request->getRawValue('bom') === '1');
            }
        } else {
            $this->response->html($this->template->render('export/summary', array(
                'values'  => array(
                    'project_id' => $project['id'],
                    'from'       => '',
                    'to'         => '',
                ),
                'errors'  => array(),
                'project' => $project,
                'title'   => t('Daily project summary export'),
            )));
        }
    }

    /**
     * Transition export
     *
     * @access public
     */
    public function transitions()
    {
        $this->common('transitionExport', 'export', t('Transitions'), 'transitions', t('Task transitions export'));
    }
}
