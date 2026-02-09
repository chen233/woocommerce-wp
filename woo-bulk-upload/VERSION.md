# 版本信息

**当前版本**: 2.2  
**发布日期**: 2025年1月14日  
**状态**: 稳定版

## 版本 2.2 更新内容

### 主要改进
1. **水印功能完全重构**
   - 修复透明背景问题
   - 简化为固定水印模式
   - 移除灰度转换功能
   - 移除自定义水印上传

2. **用户界面优化**
   - 简化图片上传方式
   - 改进错误提示信息
   - 修复重复确认框

3. **性能提升**
   - 自动提升PHP限制
   - 优化批量处理逻辑
   - 减少内存占用

### 文件变更
- `woo-bulk-upload.php` - 主插件文件
- `assets/bulk-upload.js` - JavaScript文件
- `assets/bulk-upload.css` - 样式文件
- `WATERMARK-GUIDE.md` - 新增水印指南
- `README.md` - 新增项目说明
- `CHANGELOG.md` - 更新日志
- `VERSION.md` - 版本信息

### 已删除文件
- `WATERMARK-DEBUG-GUIDE.md` - 已过时
- `WATERMARK-FIX-GUIDE.md` - 已过时

## 下一版本计划

### v2.3 (计划中)
- [ ] 支持更多图片格式
- [ ] 添加水印预览功能
- [ ] 优化大文件上传
- [ ] 增加批量编辑功能

## 兼容性

- ✅ WordPress 5.0+
- ✅ WooCommerce 3.0+
- ✅ PHP 7.0+
- ✅ PHP 8.0+

## 已知问题

无

## 升级说明

从 v2.0 升级到 v2.2：
1. 备份现有插件文件
2. 替换所有插件文件
3. 准备固定水印文件（`assets/watermark.png`）
4. 清除浏览器缓存
5. 测试水印功能

## 技术栈

- PHP 7.0+
- WordPress Plugin API
- WooCommerce API
- jQuery
- SheetJS (XLSX处理)
- PHP GD Library (图片处理)
