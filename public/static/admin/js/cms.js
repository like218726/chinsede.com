layui.define(['layer','element', 'forTree'], function(exports) {
    var layer      = layui.layer;
    var element    = layui.element;
    var forTree    = layui.forTree;
    var $          = layui.jquery;

    var nav        = null;
    var tab        = null;
    var topNav     = null;
    var tabContent = null;
    var tabTitle   = null;
    var navFilter  = null;
    var tabFilter  = null;
    var topNavFilter = null;

    /**
     * 添加导航
     */
    function addNav(data, topId, idName, pidName, nodeName, urlName) {
        topId    = topId    || 0;
        idName   = idName   || 'id';
        pidName  = pidName  || 'pid';
        nodeName = nodeName || 'node';
        urlName  = urlName  || 'url';

        var myTree = new forTree(data, idName, pidName, topId);
        var html = '';

        myTree.forBefore = function (v, k, hasChildren) {
            html += '<li class="layui-nav-item">';
        };

        myTree.forCurr = function(v, k, hasChildren) {
            // 确保所有必需字段都存在
            var idValue = v[idName] || '';
            var urlValue = v[urlName] || '';
            var nodeValue = v[nodeName] || '未命名菜单';

            // 如果是顶级菜单但不是欢迎页，不设置URL
            if (v[pidName] == 0 && urlValue && !urlValue.includes('welcome')) {
                urlValue = '';
            }

            html += '<a href="javascript:;" data-id="' + idValue + '"';

            // 只有有效URL才添加data-url属性
            if(urlValue) {
                html += ' data-url="' + urlValue + '"';
            }

            html += '>';
            html += nodeValue;

            // 如果有子菜单，添加箭头图标
            if(hasChildren) {
                html += '<i class="layui-icon layui-icon-down layui-nav-more"></i>';
            }

            html += '</a>';
        };

        myTree.callBefore = function (v, k) {
            html += '<ul class="layui-nav-child">';
        };

        myTree.callAfter = function (v, k) {
            html += '</ul>';
        };

        myTree.forAfter = function (v, k, hasChildren) {
            html += '</li>';
        };

        myTree.each();

        nav.html(html);

        // 重新初始化Layui导航组件
        element.init();
    }

    /**
     * 将侧边栏与顶部切换卡进行绑定
     */
    function bind(height) {
        height = height || 60 + 41 + 20 + 44;

        // 设置初始高度
        tabContent.height($(window).height() - height);

        // iframe自适应
        $(window).resize(function() {
            tabContent.height($(window).height() - height);
            tabContent.find('iframe').each(function () {
                $(this).height(tabContent.height());
            });
        });

        // 修复：使用Layui的导航事件处理，同时处理内容加载
        element.on('nav('+navFilter+')', function(elem) {
            var a = $(elem);
            var title = a.text();
            var src = a.data('url');
            var id = a.data('id');

            // console.log("Layui导航点击:", title, "URL:", src, "ID:", id);

            // 如果没有URL，则是顶级菜单，让Layui处理展开/收起
            if(!src) {
                // console.log("顶级菜单点击，Layui处理展开/收起:", title);
                return; // 让Layui处理展开/收起
            }

            // 验证URL有效性
            if(src === 'undefined' || src === 'http://admin.mychinsede.com/index/url') {
                // console.error("菜单项缺少有效URL", src);
                // layer.msg('菜单项缺少有效URL: ' + title, {icon: 5});
                return;
            }

            // 移除所有active类
            nav.find('li').removeClass('layui-this');
            // 添加active类到当前项
            a.parent().addClass('layui-this');

            // 确保iframe存在
            var iframe = tabContent.find('iframe');
            if(iframe.length === 0) {
                // 如果没有iframe，创建一个
                iframe = $('<iframe src="' + src + '" style="width:100%;height:100%;border:0;"></iframe>');
                tabContent.html(iframe);
            } else {
                // 如果已有iframe，只更新src
                iframe.attr('src', src);
            }

            // 调整iframe高度
            iframe.height(tabContent.height());
        });
    }

    /**
     * 根据索引点击导航栏的某个li
     */
    function clickLI(index) {
        var targetLi = nav.find('li').eq(index || 0);
        var targetA = targetLi.find('a').first();

        // 检查是否有URL，有则点击，没有则展开子菜单
        if(targetA.data('url')) {
            // 触发Layui导航点击事件
            element.tabChange(navFilter, targetA.attr('lay-id'));
            targetA.click();
        } else if(targetLi.find('.layui-nav-child').length > 0) {
            // 展开子菜单
            targetLi.addClass('layui-nav-itemed');
        }
    }

    /**
     * 导出接口
     */
    exports('cms', function(navLayFilter, tabLayFilter, topNavLayFilter) {
        navFilter  = navLayFilter;
        tabFilter  = tabLayFilter;
        topNavFilter = topNavLayFilter;

        nav        = $('.layui-nav[lay-filter='+navFilter+']').eq(0);
        tab        = $('.layui-tab[lay-filter='+tabFilter+']').eq(0);
        tabContent = tab.children('.layui-tab-content').eq(0);
        tabTitle   = tab.children('.layui-tab-title').eq(0);
        topNav     = $('.layui-nav[lay-filter='+topNavFilter+']').eq(0);

        var error = '';
        if(nav.length == 0) {
            error += '没有找到导航栏<br>';
        }

        if(tab.length == 0) {
            error += '没有找到切换卡<br>';
        }

        if(topNav.length == 0) {
            error += '没有找到顶部导航栏<br>';
        }

        if(error) {
            layer.msg('cms模块初始化失败！<br>' + error);
            return false;
        }

        return {addNav: addNav, bind: bind, clickLI: clickLI};
    });
});