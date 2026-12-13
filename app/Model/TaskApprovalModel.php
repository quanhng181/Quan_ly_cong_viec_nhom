<?php
namespace Kanboard\Model;
use Kanboard\Core\Base;
use Kanboard\Core\Security\Role;

/** UniTask approval workflow; separate from technical OPEN/CLOSED. */
class TaskApprovalModel extends Base
{
    const KEY = 'unitask_approval';
    const CONFIG = 'unitask_approval_config';
    public function labels() { return ['not_submitted'=>'Chưa gửi duyệt','pending'=>'Chờ duyệt','approved'=>'Đã duyệt','changes_requested'=>'Yêu cầu làm lại']; }
    public function state($id) {
        return json_decode($this->taskMetadataModel->get($id, self::KEY, '{}'), true) ?: ['status'=>'not_submitted','history'=>[]];
    }
    public function config($id) {
        return json_decode($this->projectMetadataModel->get($id,self::CONFIG,'{}'),true) ?: [];
    }
    public function roleFor($project, $user) { return $this->projectUserRoleModel->getUserRole($project,$user); }
    public function canClose($task) { return empty($this->config($task['project_id'])['required']) || $this->state($task['id'])['status']==='approved'; }
    public function canAct($task,$user,$action) {
        $role=$this->roleFor($task['project_id'],$user);
        $status=$this->state($task['id'])['status'];
        if (!$user || !$task['is_active'] || !$this->userModel->isActive($user)) return false;
        if ($action==='submit') return in_array($role,[Role::PROJECT_MEMBER,Role::PROJECT_MANAGER],true) && (int)$task['owner_id']===(int)$user && in_array($status,['not_submitted','changes_requested'],true);
        return in_array($action,['approve','changes'],true) && $role===Role::PROJECT_MANAGER && $status==='pending' && (int)$task['owner_id']!==(int)$user;
    }
    public function columns($project) {
        $c=$this->config($project); $out=[];
        foreach (['doing'=>'Đang làm','pending'=>'Chờ duyệt','done'=>'Hoàn thành'] as $key=>$title) {
            $id=(int)($c[$key]??0);
            $column=$id ? $this->columnModel->getById($id) : [];
            $out[$key]=!empty($column) && (int)$column['project_id']===(int)$project ? $id : (int)$this->columnModel->getColumnIdByTitle($project,$title);
        }
        return $out;
    }
    public function canMove($task,$column) {
        if ((int)$task['column_id']===(int)$column) return true;
        $c=$this->columns($task['project_id']); $s=$this->state($task['id'])['status'];
        if ($s==='pending' || $s==='approved') return false;
        return (int)$column!==$c['pending'] && (int)$column!==$c['done'];
    }
    public function change($taskId,$user,$action,$reason='') {
        $reason=trim($reason);
        if ($action==='changes' && ($reason==='' || strlen($reason)>4000)) throw new \DomainException('Nhập lý do hợp lệ (tối đa 4000 byte).');
        $pdo=$this->db->getConnection();
        $pdo->beginTransaction();
        try {
            // Lock the task before reading state; concurrent approvals serialize.
            $q=$pdo->prepare('UPDATE tasks SET date_modification=date_modification WHERE id=?'); $q->execute([$taskId]);
            $task=$this->taskFinderModel->getById($taskId);
            if (!$task || !$this->canAct($task,$user,$action)) throw new \DomainException('Không đủ quyền hoặc trạng thái không hợp lệ.');
            $cols=$this->columns($task['project_id']);
            if (in_array(0,$cols,true) || count(array_unique($cols))!==3) throw new \DomainException('Cần cấu hình ba cột nghiệm thu khác nhau trong cài đặt dự án.');
            $state=$this->state($taskId); $old=$state['status'];
            $next=['submit'=>'pending','approve'=>'approved','changes'=>'changes_requested'][$action];
            $dest=$cols[['submit'=>'pending','approve'=>'done','changes'=>'doing'][$action]];
            $now=time(); $account=$this->userModel->getById($user);
            $state['status']=$next;
            $state['history'][]=['from'=>$old,'to'=>$next,'user_id'=>$user,'name'=>$account['name']?:$account['username'],'time'=>$now,'reason'=>$action==='changes'?$reason:''];
            if ($action==='submit') { $state['submitted_by']=$user; $state['submitted_at']=$now; unset($state['reviewed_by'],$state['reviewed_at'],$state['reason']); }
            else { $state['reviewed_by']=$user; $state['reviewed_at']=$now; $state['reason']=$action==='changes'?$reason:''; }
            $json=json_encode($state,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $table='task_has_metadata';
            if ($this->taskMetadataModel->exists($taskId,self::KEY)) {
                $q=$pdo->prepare("UPDATE $table SET value=?,changed_on=?,changed_by=? WHERE task_id=? AND name=?"); $q->execute([$json,$now,$user,$taskId,self::KEY]);
            } else {
                $q=$pdo->prepare("INSERT INTO $table (task_id,name,value,changed_on,changed_by) VALUES (?,?,?,?,?)"); $q->execute([$taskId,self::KEY,$json,$now,$user]);
            }
            if ((int)$task['column_id']!==$dest) {
                $q=$pdo->prepare('UPDATE tasks SET position=position-1 WHERE project_id=? AND swimlane_id=? AND column_id=? AND position>?'); $q->execute([$task['project_id'],$task['swimlane_id'],$task['column_id'],$task['position']]);
                $q=$pdo->prepare('SELECT COALESCE(MAX(position),0)+1 FROM tasks WHERE project_id=? AND swimlane_id=? AND column_id=?'); $q->execute([$task['project_id'],$task['swimlane_id'],$dest]); $pos=$q->fetchColumn();
                $q=$pdo->prepare('UPDATE tasks SET column_id=?,position=?,date_moved=?,date_modification=? WHERE id=?'); $q->execute([$dest,$pos,$now,$now,$taskId]);
                if (!$this->transitionModel->save($user,['project_id'=>$task['project_id'],'task_id'=>$taskId,'src_column_id'=>$task['column_id'],'dst_column_id'=>$dest,'date_moved'=>$task['date_moved']])) throw new \DomainException('Không lưu được lịch sử chuyển cột.');
            }
            $recipients=$action==='submit'?array_keys($this->projectUserRoleModel->getAllUsersGroupedByRole($task['project_id'])[Role::PROJECT_MANAGER]??[]):[$task['owner_id']];
            foreach (array_unique($recipients) as $recipient) {
                if ($action==='submit' && $this->roleFor($task['project_id'],$recipient)!==Role::PROJECT_MANAGER) continue;
                if (!$recipient || (int)$recipient===(int)$user || !$this->userModel->isActive($recipient) || !$this->roleFor($task['project_id'],$recipient)) continue;
                $q=$pdo->prepare('INSERT INTO user_has_unread_notifications (user_id,date_creation,event_name,event_data) VALUES (?,?,?,?)');
                $q->execute([$recipient,$now,'unitask.approval',json_encode(['task'=>['id'=>$taskId,'project_id'=>$task['project_id']], 'status'=>$next,'reason'=>$action==='changes'?$reason:''],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
            }
            $pdo->commit(); return true;
        } catch (\Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }
}
