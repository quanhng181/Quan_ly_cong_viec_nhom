<?php
namespace Kanboard\Plugin\UniTaskApproval\Controller;
use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;
class ApprovalController extends BaseController {
    public function submit(){ $this->process('submit'); }
    public function approve(){ $this->process('approve'); }
    public function requestChanges(){ $this->process('changes'); }
    private function process($action){
        if (!$this->request->isPost()) throw new AccessForbiddenException();
        $this->checkCSRFForm(); $task=$this->getTask(); $user=$this->userSession->getId();
        if (!$this->taskApprovalModel->canAct($task,$user,$action)) throw new AccessForbiddenException();
        $reason=$this->request->getRawValue('reason');
        try { $this->taskApprovalModel->change($task['id'],$user,$action,is_string($reason)?$reason:''); $this->flash->success('Cập nhật nghiệm thu thành công.'); }
        catch (\DomainException $e){$this->flash->failure($e->getMessage());}
        catch (\Throwable $e){$this->logger->error($e->getMessage());$this->flash->failure('Không thể cập nhật nghiệm thu.');}
        $this->response->redirect($this->helper->url->to('TaskViewController','show',['task_id'=>$task['id']]),true);
    }
    private function managedProject(){ $p=$this->getProject(); if ($this->taskApprovalModel->roleFor($p['id'],$this->userSession->getId())!=='project-manager') throw new AccessForbiddenException(); return $p; }
    public function settings(){
        $p=$this->managedProject();
        $this->response->html($this->helper->layout->project('UniTaskApproval:project/settings',['project'=>$p,'title'=>'Cài đặt nghiệm thu','columns'=>$this->columnModel->getList($p['id']),'selected'=>$this->taskApprovalModel->columns($p['id']),'config'=>$this->taskApprovalModel->config($p['id'])]));
    }
    public function saveSettings(){
        if (!$this->request->isPost()) throw new AccessForbiddenException();
        $this->checkCSRFForm(); $p=$this->managedProject(); $cols=$this->columnModel->getList($p['id']); $c=[];
        foreach(['doing','pending','done'] as $key) $c[$key]=(int)$this->request->getRawValue($key);
        if (count(array_unique($c))!==3 || array_diff($c,array_keys($cols)) || in_array(0,$c,true)) {$this->flash->failure('Chọn ba cột hợp lệ và khác nhau.');}
        else { $c['required']=$this->request->getRawValue('required')==='1'; $ok=$this->projectMetadataModel->save($p['id'],[\Kanboard\Model\TaskApprovalModel::CONFIG=>json_encode($c)]); if($ok)$this->flash->success('Đã lưu cấu hình nghiệm thu.');else $this->flash->failure('Không lưu được cấu hình.'); }
        $this->response->redirect($this->helper->url->to('ApprovalController','settings',['plugin'=>'UniTaskApproval','project_id'=>$p['id']]),true);
    }
}
