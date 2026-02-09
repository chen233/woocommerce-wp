jQuery(document).ready(function($) {
    // 处理导出按钮点击事件
    $(document).on('click', '.woosw-export-btn', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var key = $button.data('key');
        var format = $button.data('format');
        var originalText = $button.html();
        
        // 禁用按钮并显示加载状态
        $button.prop('disabled', true);
        if (format === 'excel') {
            $button.html('<span class="export-icon">⏳</span>' + wishlist_export_ajax.exporting_excel_text);
        } else {
            $button.html('<span class="export-icon">⏳</span>' + wishlist_export_ajax.exporting_text);
        }
        
        // 创建隐藏的表单来提交导出请求
        var form = $('<form>', {
            'method': 'POST',
            'action': wishlist_export_ajax.ajax_url,
            'target': '_blank'
        });
        
        // 添加必要的字段
        form.append($('<input>', {
            'type': 'hidden',
            'name': 'action',
            'value': 'export_wishlist'
        }));
        
        form.append($('<input>', {
            'type': 'hidden',
            'name': 'key',
            'value': key
        }));
        
        form.append($('<input>', {
            'type': 'hidden',
            'name': 'format',
            'value': format
        }));
        
        form.append($('<input>', {
            'type': 'hidden',
            'name': 'nonce',
            'value': wishlist_export_ajax.nonce
        }));
        
        // 将表单添加到页面并提交
        $('body').append(form);
        form.submit();
        form.remove();
        
        // 恢复按钮状态
        setTimeout(function() {
            $button.prop('disabled', false);
            $button.html(originalText);
        }, 3000);
    });
    
    // 为导出按钮添加悬停效果
    $(document).on('mouseenter', '.woosw-export-btn', function() {
        $(this).addClass('hover');
    }).on('mouseleave', '.woosw-export-btn', function() {
        $(this).removeClass('hover');
    });
    
    // 添加提示信息
    $(document).on('mouseenter', '.woosw-export-csv', function() {
        $(this).attr('title', 'Export as CSV format, can be opened with Excel or other spreadsheet software');
    });
    
    $(document).on('mouseenter', '.woosw-export-excel', function() {
        $(this).attr('title', 'Export as Excel format with beautiful formatting and auto-width columns');
    });
    
    // 添加成功提示
    $(document).on('click', '.woosw-export-btn', function() {
        var $info = $('.woosw-export-info');
        $info.html('<small style="color: #28a745;">✓ File is downloading...</small>');
        
        setTimeout(function() {
            $info.html('<small>Click button to download wishlist product information table</small>');
        }, 5000);
    });
});