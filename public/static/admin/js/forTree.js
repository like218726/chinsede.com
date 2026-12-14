/**
 * 递归遍历树形类
 */
layui.define(function(exports) {
    /**
     * 导出接口
     */
    exports('forTree', function (arr, idName, pidName, topId) {
        var _that     = this; //对象本身
        var _father   = []; //所有顶级节点
        var _children = []; //所有子节点
        var _idName   = idName  || 'id'; //id名称
        var _pidName  = pidName || 'pid'; //父id名称
        var _topId    = topId   || 0; //顶级节点父id

        // console.log("forTree参数:", {idName, pidName, topId});
        // console.log("forTree数据:", arr);

        for(var i = 0; i < arr.length; i++) {
            var item = arr[i];
            // 确保字段存在
            if(!item[_pidName]) item[_pidName] = 0;

            if(item[_pidName] == _topId) {
                _father.push(item);
            }else{
                _children.push(item);
            }
        }

        // console.log("顶级节点:", _father);
        // console.log("子节点:", _children);

        /**
         * 循环之前回调
         */
        this.forBefore  = function(v, k, hasChildren) {};
        /**
         * 循环时回调
         */
        this.forCurr    = function(v, k, hasChildren) {};
        /**
         * 递归之前回调
         */
        this.callBefore = function(v, k) {};
        /**
         * 递归之后回调
         */
        this.callAfter  = function(v, k) {};
        /**
         * 循环之后回调
         */
        this.forAfter   = function(v, k, hasChildren) {};

        /**
         * 获取某个节点的一级子节点
         */
        this.getChildren = function(id) {
            var son = [];

            for(var i = 0; i < _children.length; i++) {
                var child = _children[i];
                // 确保字段存在
                if(!child[_pidName]) child[_pidName] = 0;

                if(child[_pidName] == id) {
                    son.push(child);
                }
            }

            return son;
        };

        /**
         * 开始循环
         */
        this.each = function(arr, depth) {
            if(arr == undefined) {
                arr = _father;
            }
            var depth = depth ? depth : 0;

            for(var i = 0; i < arr.length; i++) {
                var item = arr[i];
                var children = _that.getChildren(item[_idName]);
                var counter = children.length;

                // 修复：添加hasChildren参数传递
                _that.forBefore(item, i, counter > 0);
                _that.forCurr(item, i, counter > 0);

                if(counter && depth < 10) { // 添加深度限制防止无限递归
                    _that.callBefore(item, i);
                    _that.each(children, depth + 1);
                    _that.callAfter(item, i);
                }

                _that.forAfter(item, i, counter > 0);
            }
        }
    });
});