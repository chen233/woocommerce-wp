# 紧急修复指南

## 如果网站出现"严重错误"

### 1. 立即禁用插件
通过FTP或文件管理器，将插件文件夹重命名：
```
woo-bulk-upload → woo-bulk-upload-disabled
```

### 2. 检查错误日志
查看WordPress错误日志文件：
- `/wp-content/debug.log`
- `/error_log`
- 服务器错误日志

### 3. 恢复插件（如果需要）
如果需要恢复插件功能：

1. 重新启用插件文件夹名称
2. 检查PHP版本兼容性（建议PHP 7.4+）
3. 确保服务器支持GD库

### 4. 重置批量水印状态
如果批量水印功能卡死，运行：
```php
// 在WordPress后台 > 工具 > 站点健康 > 信息 > 调试信息中运行
delete_option('woo_bulk_watermark_ids');
```

### 5. 服务器配置检查
确保以下PHP设置：
```ini
memory_limit = 512M
max_execution_time = 300
upload_max_filesize = 64M
post_max_size = 64M
```

### 6. 联系支持
如果问题持续存在：
- 微信号：un_joli_chats
- 提供错误日志内容
- 说明服务器环境信息

## 常见错误解决方案

### "Fatal error: Cannot redeclare"
- 检查是否有重复的函数定义
- 确保插件只被加载一次

### "Parse error: syntax error"
- 检查PHP语法错误
- 确保所有括号正确闭合

### "Call to undefined function"
- 检查WordPress和WooCommerce是否正确安装
- 确保所需的PHP扩展已启用

### 内存不足错误
- 增加PHP内存限制
- 减少批处理大小
- 优化图片文件大小