<?php
namespace Kanboard\Plugin\UniTaskApproval\Helper;
use Kanboard\Core\Base;
class ApprovalHelper extends Base {
    public function state($id){return $this->taskApprovalModel->state($id);}
    public function labels(){return $this->taskApprovalModel->labels();}
    public function canAct($task,$action){return $this->taskApprovalModel->canAct($task,$this->userSession->getId(),$action);}
    public function manager($project){return $this->taskApprovalModel->roleFor($project,$this->userSession->getId())==='project-manager';}
}
