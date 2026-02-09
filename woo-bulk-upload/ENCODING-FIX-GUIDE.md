# 🔧 防乱码配置指南

## 问题说明

在翻译功能中，中文字符可能会出现乱码问题。本指南提供了完整的解决方案，确保翻译过程中中文字符的正确处理。

## 🛠️ 已实施的防乱码措施

### 1. 服务器端编码处理

#### PHP 文本处理
```php
// 确保输入文本是 UTF-8 编码
$text = mb_convert_encoding($text, 'UTF-8', 'auto');

// 使用 wp_unslash 正确处理 POST 数据
$text = wp_unslash($_POST['text']);

// 清理 HTML 实体
$translated = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
```

#### HTTP 请求头设置
```php
'headers' => array(
    'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
    'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
    'Accept-Encoding' => 'gzip, deflate, br'
)
```

### 2. 前端编码处理

#### AJAX 请求配置
```javascript
$.ajax({
    dataType: 'json',
    contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
    // ...
});
```

#### CSV 下载处理
```javascript
// 添加 UTF-8 BOM 标记
const BOM = '\uFEFF';
const blob = new Blob([BOM + csvContent], { type: 'text/csv;charset=utf-8;' });
```

### 3. 翻译 API 优化

#### Google 翻译
- 使用 RFC3986 URL 编码
- 设置正确的 User-Agent
- 清理响应中的 BOM 标记

#### 百度翻译
- UTF-8 编码验证
- 响应体编码转换
- HTML 实体解码

#### 有道翻译
- 签名字符串 UTF-8 处理
- 响应数据编码验证
- 错误处理和回退机制

## 🔍 服务器环境检查

### PHP 配置要求
```ini
# php.ini 设置
default_charset = "UTF-8"
mbstring.internal_encoding = UTF-8
mbstring.http_output = UTF-8
mbstring.encoding_translation = On
```

### WordPress 配置
```php
# wp-config.php 设置
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');
```

### MySQL 配置
```sql
-- 数据库字符集
ALTER DATABASE your_database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 表字符集
ALTER TABLE wp_posts CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 🧪 测试方法

### 1. 基础编码测试
```php
// 在插件中添加测试函数
public function test_encoding() {
    $test_text = "测试中文字符：你好世界！";
    $encoded = mb_convert_encoding($test_text, 'UTF-8', 'auto');
    error_log("Original: " . $test_text);
    error_log("Encoded: " . $encoded);
    error_log("Encoding: " . mb_detect_encoding($encoded));
}
```

### 2. 翻译结果验证
```javascript
// 在浏览器控制台测试
console.log('原文:', '苹果手机');
console.log('译文:', translatedText);
console.log('编码检查:', encodeURIComponent(translatedText));
```

### 3. CSV 文件验证
1. 下载翻译后的 CSV 文件
2. 用记事本打开检查编码
3. 用 Excel 导入验证显示效果

## ⚠️ 常见问题解决

### 问题 1: 翻译结果显示乱码
**原因**: 服务器响应编码不正确
**解决**: 
```php
// 强制转换响应编码
$body = mb_convert_encoding($body, 'UTF-8', 'auto');
```

### 问题 2: CSV 文件在 Excel 中乱码
**原因**: 缺少 BOM 标记
**解决**:
```javascript
// 添加 UTF-8 BOM
const BOM = '\uFEFF';
const blob = new Blob([BOM + csvContent], { type: 'text/csv;charset=utf-8;' });
```

### 问题 3: 数据库存储乱码
**原因**: 数据库字符集不支持
**解决**:
```sql
-- 升级到 utf8mb4
ALTER TABLE wp_posts CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 问题 4: AJAX 传输乱码
**原因**: 请求头编码设置错误
**解决**:
```javascript
// 设置正确的 Content-Type
contentType: 'application/x-www-form-urlencoded; charset=UTF-8'
```

## 🔧 调试工具

### 1. PHP 调试
```php
// 检查字符编码
function debug_encoding($text, $label = '') {
    error_log($label . " - Text: " . $text);
    error_log($label . " - Encoding: " . mb_detect_encoding($text));
    error_log($label . " - Length: " . mb_strlen($text, 'UTF-8'));
}
```

### 2. JavaScript 调试
```javascript
// 检查字符编码
function debugEncoding(text, label = '') {
    console.log(label + ' - Text:', text);
    console.log(label + ' - Length:', text.length);
    console.log(label + ' - Encoded:', encodeURIComponent(text));
}
```

### 3. 网络请求调试
- 使用浏览器开发者工具查看网络请求
- 检查请求和响应的 Content-Type
- 验证数据传输过程中的编码

## 📋 最佳实践

### 1. 统一编码标准
- 所有文件使用 UTF-8 编码保存
- 数据库使用 utf8mb4 字符集
- HTTP 传输指定 UTF-8 编码

### 2. 输入验证
```php
// 验证和清理输入
$text = wp_unslash($_POST['text']);
$text = mb_convert_encoding($text, 'UTF-8', 'auto');
$text = sanitize_textarea_field($text);
```

### 3. 输出处理
```php
// 确保输出编码正确
$output = mb_convert_encoding($output, 'UTF-8', 'auto');
$output = html_entity_decode($output, ENT_QUOTES | ENT_HTML5, 'UTF-8');
```

### 4. 错误处理
```php
// 翻译失败时的处理
if (!$translated_text || mb_detect_encoding($translated_text) === false) {
    error_log('Translation encoding error for text: ' . $text);
    return false;
}
```

## 🚀 性能优化

### 1. 编码检测缓存
```php
// 缓存编码检测结果
private $encoding_cache = array();

private function detect_encoding_cached($text) {
    $hash = md5($text);
    if (!isset($this->encoding_cache[$hash])) {
        $this->encoding_cache[$hash] = mb_detect_encoding($text);
    }
    return $this->encoding_cache[$hash];
}
```

### 2. 批量编码转换
```php
// 批量处理编码转换
private function batch_convert_encoding($texts) {
    return array_map(function($text) {
        return mb_convert_encoding($text, 'UTF-8', 'auto');
    }, $texts);
}
```

---

## 📞 技术支持

如果仍然遇到编码问题：

1. **检查服务器环境**：确认 PHP mbstring 扩展已启用
2. **验证数据库配置**：确认使用 utf8mb4 字符集
3. **测试网络环境**：确认翻译 API 访问正常
4. **查看错误日志**：检查 WordPress 和服务器错误日志

通过以上措施，可以有效防止翻译过程中的中文乱码问题。