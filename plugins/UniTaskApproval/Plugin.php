<?php
namespace Kanboard\Plugin\UniTaskApproval;
use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
class Plugin extends Base {
    public function initialize() {
        $this->helper->register('approval', \Kanboard\Plugin\UniTaskApproval\Helper\ApprovalHelper::class);
        $this->projectAccessMap->add('ApprovalController','submit',Role::PROJECT_MEMBER);
        $this->projectAccessMap->add('ApprovalController',['approve','requestChanges','settings','saveSettings'],Role::PROJECT_MANAGER);
        $this->template->hook->attach('template:task:show:top','UniTaskApproval:task/actions');
        $this->template->hook->attach('template:board:private:task:before-title','UniTaskApproval:task/card');
        $this->template->hook->attach('template:project:sidebar','UniTaskApproval:project/link');
    }
    public function getPluginName(){return 'UniTask Approval';}
    public function getPluginDescription(){return 'Duyệt và nghiệm thu công việc';}
    public function getPluginVersion(){return '1.0.0';}
    public function getPluginAuthor(){return 'UniTask';}
}
