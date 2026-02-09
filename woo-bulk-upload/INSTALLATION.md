# 安装指南

## 系统要求

### 必需环境
- **WordPress**: 5.0 或更高版本
- **WooCommerce**: 3.0 或更高版本
- **PHP**: 7.4 或更高版本
- **MySQL**: 5.6 或更高版本

### 服务器配置
- **内存限制**: 建议 256MB 或更高
- **上传限制**: 建议 64MB 或更高（用于 ZIP 文件）
- **执行时间**: 建议 300 秒或更高（用于批量处理）
- **ZIP 扩展**: 必须启用 PHP ZipArchive 扩展

## 安装步骤

### 方法一：WordPress 后台安装
1. 登录 WordPress 管理后台
2. 进入 "插件" → "安装插件"
3. 点击 "上传插件"
4. 选择 `woo-bulk-upload.zip` 文件
5. 点击 "现在安装"
6. 安装完成后点击 "激活插件"

### 方法二：FTP 上传安装
1. 解压 `woo-bulk-upload.zip` 文件
2. 通过 FTP 将 `woo-bulk-upload` 文件夹上传到 `/wp-content/plugins/` 目录
3. 登录 WordPress 后台
4. 进入 "插件" 页面
5. 找到 "WooCommerce 批量上传" 并点击 "激活"

### 方法三：手动安装
1. 下载插件文件
2. 解压到 WordPress 安装目录的 `wp-content/plugins/` 文件夹
3. 确保文件夹名称为 `woo-bulk-upload`
4. 在 WordPress 后台激活插件

## 激活后设置

### 1. 检查依赖
激活插件后，系统会自动检查：
- WooCommerce 是否已安装并激活
- PHP 扩展是否满足要求
- 文件权限是否正确

### 2. 访问插件
激活成功后，在 WordPress 后台可以看到：
- **WooCommerce** → **批量上传** 菜单项

### 3. 权限设置
确保当前用户具有以下权限：
- `manage_woocommerce` - 管理 WooCommerce
- `upload_files` - 上传文件
- `edit_products` - 编辑产品

## 服务器配置优化

### PHP 配置建议
在 `php.ini` 文件中设置：

```ini
# 内存限制
memory_limit = 256M

# 上传文件大小限制
upload_max_filesize = 64M
post_max_size = 64M

# 执行时间限制
max_execution_time = 300
max_input_time = 300

# 文件上传数量限制
max_file_uploads = 100
```

### WordPress 配置
在 `wp-config.php` 文件中添加：

```php
# 增加内存限制
define('WP_MEMORY_LIMIT', '256M');

# 增加最大执行时间
define('WP_MAX_EXECUTION_TIME', 300);
```

### .htaccess 配置
在网站根目录的 `.htaccess` 文件中添加：

```apache
# 增加上传限制
php_value upload_max_filesize 64M
php_value post_max_size 64M
php_value max_execution_time 300
php_value max_input_time 300
```

## 故障排除

### 常见问题

#### 1. 插件无法激活
**可能原因**：
- WooCommerce 未安装或未激活
- PHP 版本过低
- 缺少必要的 PHP 扩展

**解决方案**：
- 确保 WooCommerce 已正确安装
- 升级 PHP 到 7.4 或更高版本
- 联系主机商启用 ZipArchive 扩展

#### 2. ZIP 文件上传失败
**可能原因**：
- 文件过大超出服务器限制
- ZIP 文件损坏
- 服务器磁盘空间不足

**解决方案**：
- 检查服务器上传限制设置
- 重新创建 ZIP 文件
- 清理服务器磁盘空间

#### 3. 图片无法关联
**可能原因**：
- 图片文件名与 XLSX 不匹配
- 图片格式不支持
- 媒体库权限问题

**解决方案**：
- 检查文件名是否完全一致
- 使用支持的图片格式
- 检查 wp-content/uploads 目录权限

### 调试模式
如需调试，在 `wp-config.php` 中启用：

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

调试日志位于：`/wp-content/debug.log`

## 卸载说明

### 完全卸载
1. 在插件页面停用插件
2. 点击 "删除" 删除插件文件
3. 如需清理数据，可手动删除相关数据库记录

### 保留数据卸载
如果只是临时停用，直接在插件页面点击 "停用" 即可，所有数据将被保留。

## 技术支持

如遇到安装或使用问题，请：
1. 查看本文档的故障排除部分
2. 检查 WordPress 和 WooCommerce 版本兼容性
3. 确认服务器环境满足要求
4. 联系插件作者获取技术支持

---

**作者**: 飞鸟辽  
**版本**: 2.0  
**更新日期**: 2026年1月9日