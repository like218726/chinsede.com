<?php

namespace app\admin\controller;

use app\common\datas\AuthGroup;
use think\Db;
use think\Exception;

class Role extends Base {

	/**
	 * 
	 * 列表
	 * 
	 */
	public function index(){
        if ($this->request->isGet()) {
            $this->assign('status', AuthGroup::$_auth_group['status']);
            return $this->fetch("Role/index");
        }
    }

    /**
     * 搜索
     * @return \think\response\Json
     * @throws \think\Exception
     */
    public function ajaxGetIndex(){
	    if ($this->request->isGet()) {
	        $page = input('get.page', 1, 'trim');
	        $pageSize = input('get.limit', 20, 'trim');
	        $name = input('get.name', '', 'trim');
	        $status = input('get.status', '', 'trim');

	        $where = [];
            if ($name != '') {
                $where['name'] = $name;
            }
	        if ($status != '') {
	            $where['status'] = $status;
            }

	        $count = model('AuthGroup')->where($where)->count();
	        $result = model('AuthGroup')->where($where)->order('group_id desc')->page($page, $pageSize)->select();
            $status_on = 0;
            $status_off = 0;
	        if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 0) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    $result[$key]['status'] = isset(AuthGroup::$_auth_group['status'][$value['status']]) ? AuthGroup::$_auth_group['status'][$value['status']] : '';
                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     * 
     * 添加
     * 
     */
    public function add() {
        if ($this->request->isPost()) {
            $postData = input('post.');
            
            $row = model('AuthGroup')->get(['name'=>trim($postData['name'])]);
            if ($row) {
            	return $this->ajaxError(trim($postData['name']).'已存在');
            }
                        
            model('AuthGroup')->save(['name'=>trim($postData['name']), 'description'=>trim($postData['description'])]);
            $groupId = model('AuthGroup')->getLastInsID();

            $needAdd = [];
            if(!empty($postData['rule']))
            {
                foreach ($postData['rule'] as $key => $value) {
                    if (!empty($value)) {
                        $data['url'] = $value;
                        $data['group_id'] = $groupId;
                        $needAdd[] = $data;
                    }
                }
            }
            if (count($needAdd)) {
                model('AuthRule')->saveAll($needAdd);
            }

            if ($groupId > 0) {
                return $this->ajaxSuccess('添加成功');

            } else {
                return $this->ajaxError('添加失败');
            }
        } else {
            $originList = model('Menu')->order('sort asc')->where('menu_id not in (4,5,6,7,8,9)')->select()->toArray();
            $list = listToTree($originList);

            return $this->fetch("Role/add", ['list'=>$list]);
        }
    }

    /**
     * 
     * 编辑
     * 
     */
    public function edit() {
        if ($this->request->isGet()) {
            $group_id = input('get.group_id', '0', 'trim');
            $detail = model('AuthGroup')->where('group_id', $group_id)->find();

            $has =  collection(model('AuthRule')->where(array('group_id' => $group_id))->select())->toArray();
            $hasRule = array_column($has, 'url');
            $originList = model('Menu')->order('sort asc')->select()->toArray();
            $list = listToTree($originList);

            return $this->fetch("Role/add", ['detail'=>$detail, 'hasRule'=>$hasRule, 'list'=>$list]);
        } elseif ($this->request->isPost()) {

            $postData = input('post.');
            $groupId = $postData['group_id'];
            
            $row = model('AuthGroup')->get(['group_id'=>$groupId]);
            if ($row['name'] != trim($postData['name'])) {
            	$count = model('AuthGroup')->where(['name'=>trim($postData['name'])])->count();
            	if ($count) {
            		return $this->ajaxError(trim($postData['name']).'已存在');
            	}
            }
            
            $res = model('AuthGroup')->save(['name'=>trim($postData['name']), 'description'=>trim($postData['description'])], ['group_id'=>$groupId]);

            $needAdd = [];
            $has = collection(model('AuthRule')->where('group_id', $groupId)->select())->toArray();
            $hasRule = array_column($has, 'url');
            $needDel = array_flip($hasRule);
            if(!empty($postData['rule']))
            {
                foreach ($postData['rule'] as $key => $value) {
                    if (!empty($value)) {
                        if (!in_array($value, $hasRule)) {
                            $data['url'] = $value;
                            $data['group_id'] = $groupId;
                            $needAdd[] = $data;
                        } else {
                            unset($needDel[$value]);
                        }
                    }
                }
            }

            if (count($needAdd)) {
                model('AuthRule')->saveAll($needAdd);
            }
            if (count($needDel)) {
                $urlArr = array_keys($needDel);
                model('AuthRule')->where(array('group_id' => $groupId, 'url' => array('in', $urlArr)))->delete();
            }

            if ($res === false) {
                return $this->ajaxError('修改失败');
            } else {
                return $this->ajaxSuccess('修改成功');
            }
        } else {
            return $this->ajaxError('非法操作');
        }
    }

    /**
     * 
     * 删除
     * 
     */
    public function del() {
		if ($this->request->isPost()) {
            $group_id = input('post.group_id', '0', 'trim');
	        if ($group_id == cache('ADMIN_GROUP')) {
	            $this->error('没有权限');
	        }
	
	        $user = model('AdminUser')->get(['group_id'=>$group_id]);
	        if(!empty($user))
	        {
	            return $this->ajaxError('该角色下有归属人员，无法删除');
	        }

            //事务处理
            Db::startTrans();
	        try {
                model('AuthGroup')->where('group_id', $group_id)->delete();
                model('AuthRule')->where('group_id', $group_id)->delete();
                Db::commit();
                return $this->ajaxSuccess('删除成功');
            } catch (\Exception $e) {
	            Db::rollback();
                return $this->ajaxError('删除失败:'.$e->getMessage());
            }
		}
    }

}