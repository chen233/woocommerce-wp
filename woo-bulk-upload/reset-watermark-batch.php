<?php
/**
 * 重置批量水印处理状态
 * 如果批量水印处理卡死，可以运行此脚本重置状态
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    // 如果不在WordPress环境中，尝试加载WordPress
    $wp_config_path = dirname(__FILE__) . '/../../../wp-config.php';
    if (file_exists($wp_config_path)) {
        require_once($wp_config_path);
    } else {
        die('请在WordPress环境中运行此脚本');
    }
}

// 检查权限
if (!current_user_can('manage_options')) {
    die('权限不足');
}

// 清理批量水印处理的临时数据
delete_option('woo_bulk_watermark_ids');

echo "批量水印处理状态已重置。现在可以重新开始批量水印处理。\n";
echo "如果问题持续存在，请检查：\n";
echo "1. 服务器内存限制（建议至少512MB）\n";
echo "2. PHP执行时间限制\n";
echo "3. 图片文件大小（建议单个文件不超过10MB）\n";
echo "4. 服务器负载情况\n";
?>