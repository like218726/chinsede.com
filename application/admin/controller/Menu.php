<?php

namespace app\admin\controller;

class Menu extends Base {

    /**
     * 
     * 获取菜单列表
     * 
     */
    public function index() {
    	if ($this->request->isGet()) {
            $this->assign('status', \app\common\datas\AdminUser::$_admin_user['status']);
            $this->assign('group_id', model('AuthGroup')->select());
	        return $this->fetch("Menu/index");
    	}
    }

    //ajax请求
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 2000, 'trim');
            $username = input('get.username', '', 'trim');
            $nickname = input('get.nickname', '', 'trim');
            $status = input('get.status', '', 'trim');
            $group_id = input('get.group_id', '', 'trim');

            $where = [];
            if ($username != '') {
                $where['a.username'] = $username;
            }
            if ($nickname != '') {
                $where['a.nickname'] = $nickname;
            }
            if ($status != '') {
                $where['a.status'] = $status;
            }
            if ($group_id != '') {
                $where['a.group_id'] = $group_id;
            }

            $count = model('Menu')
                   ->where($where)
                   ->count();
            $result = model('Menu')
                    ->where($where)
                    ->page($page, $pageSize)
                    ->select();
            $result = collection($result)->toArray();
	        $result = formatTree(listToTree($result));
	        $status_on = 0;
	        $status_off = 0;
            if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 1) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    $result[$key]['name'] = $value['namePrefix'].$value['name'];
                    $result[$key]['status'] = isset(\app\common\datas\Menu::$_menu['status'][$value['status']]) ? \app\common\datas\Menu::$_menu['status'][$value['status']] : '';
                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     *
     * 新增菜单
     *
     */
    public function add() {
        if ($this->request->isPost()) {
            $data = input('post.');
            $data['status'] = isset($data['status']) ? 1 : 0;

            // 先保存基本数据
            $res = model('Menu')->save($data);
            $id = model('Menu')->getLastInsID();

            // 计算层级和路径
            $level = 0;
            $idpath = '||'.$id.'||';

            if($data['fid'] > 0) {
                // 获取父菜单信息
                $parent = model('Menu')->where('menu_id', $data['fid'])->find();

                if ($parent) {
                    // 设置路径
                    $idpath = $parent['idpath'].$id.'||';

                    // 计算层级：父级层级+1，但不超过2
                    $level = $parent['level'] + 1;
                    if ($level > 2) {
                        $level = 2; // 最大层级为2（按钮级别）
                    }
                }
            }

            // 更新路径和层级
            model('Menu')->save(['idpath' => $idpath, 'level' => $level], ['menu_id' => $id]);

            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $originList = model('Menu')->order('sort asc')->select()->toArray();
            $fid = '';
            $id = input('get.menu_id', '0', 'trim');

            if (!empty($id)) {
                $fid = $id;

                // 检查是否可以选择该菜单作为父级（不能选择按钮级别的菜单作为父级）
                $parentMenu = model('Menu')->where('menu_id', $id)->find();
                if ($parentMenu && $parentMenu['level'] >= 2) {
                    // 如果选择的是按钮级别的菜单，不能作为父级，重置为0
                    $fid = 0;
                }
            }

            $options = array_column(formatTree(listToTree($originList)), 'showName', 'menu_id');

            // 过滤选项，只显示层级小于2的菜单（即只允许顶级菜单和菜单列表作为父级）
            $filteredOptions = [0 => '顶级菜单'];
            foreach ($options as $menuId => $showName) {
                if ($menuId > 0) {
                    $menu = model('Menu')->where('menu_id', $menuId)->find();
                    if ($menu && $menu['level'] < 2) {
                        $filteredOptions[$menuId] = $showName;
                    }
                }
            }

            return $this->fetch("Menu/add", ["options" => $filteredOptions, 'fid' => $fid]);
        }
    }

    /**
     * 
     * 显示菜单
     * 
     */
    public function open() {
    	if ($this->request->isPost()) {
    	    $menu_id = input('post.menu_id', '0', 'trim');
	        $res = model('Menu')->save(['status' => 0], ['menu_id'=>$menu_id]);
	        if ($res === false) {
	            return $this->ajaxError('操作失败');
	        } else {
	            return $this->ajaxSuccess('操作成功');
	        }   		
    	}
    }

    /**
     * 
     * 隐藏菜单
     * 
     */
    public function close() {
    	if ($this->request->isPost()) {
            $menu_id = input('post.menu_id', '0', 'trim');
	        $res = model('Menu')->save(['status' => 1], ['menu_id'=>$menu_id]);
	        if ($res === false) {
	            return $this->ajaxError('操作失败');
	        } else {
	            return $this->ajaxSuccess('操作成功');
	        }
    	}
    }

    /**
     * 编辑菜单
     */
    public function edit() {
        if ($this->request->isGet()) {
            $menu_id = input('get.menu_id' , '0', 'trim');
            $originList = model('Menu')->order('sort asc')->select()->toArray();
            $list = $this->buildArrByNewKey($originList);
            $listInfo = $list[$menu_id];
            $options = array_column(formatTree(listToTree($originList)), 'showName', 'menu_id');

            return $this->fetch("Menu/add",["detail"=>$listInfo, 'options'=>$options]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            $postData['status'] = isset($postData['status']) ? 1 : 0;

            // 获取原始菜单信息
            $originalMenu = model('Menu')->where('menu_id', $postData['menu_id'])->find();

            // 检查父级菜单是否发生变化
            if ($postData['fid'] != $originalMenu['fid']) {
                // 父级菜单发生变化，重新计算层级和路径
                if ($postData['fid'] > 0) {
                    $parent = model('Menu')->where('menu_id', $postData['fid'])->find();
                    $postData['level'] = $parent['level'] + 1;
                    $postData['idpath'] = $parent['idpath'] . $postData['menu_id'] . '||';
                } else {
                    // 设置为顶级菜单
                    $postData['level'] = 0;
                    $postData['idpath'] = '||' . $postData['menu_id'] . '||';
                }
            } else {
                // 父级菜单未变化，保持原来的层级和路径
                $postData['level'] = $originalMenu['level'];
                $postData['idpath'] = $originalMenu['idpath'];
            }

            $res = model('Menu')->save($postData, ['menu_id'=>$postData['menu_id']]);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * 
     * 删除菜单
     * 
     */
    public function del() {
    	if ($this->request->isPost()) {
	        $menu_id = input('post.menu_id', '0', 'trim');
	        $childNum = model('Menu')->where('fid', $menu_id)->count();
	        if ($childNum) {
	            return $this->ajaxError("当前菜单存在子菜单,不可以被删除!");
	        } else {
	            model('Menu')->where('menu_id', $menu_id)->delete();
	            return $this->ajaxSuccess('操作成功');
	        }
    	}
    }
}