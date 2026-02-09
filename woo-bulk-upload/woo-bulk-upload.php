<?php
/**
 * Plugin Name: WooCommerce 批量上传
 * Description: 批量上传 WooCommerce 产品和图片，支持 XLSX 格式和一键翻译功能，完全避免中文乱码问题
 * Version: 2.2
 * Author: 飞鸟辽
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 检查 WooCommerce 是否激活
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

class WooBulkUpload {
    
    public function __construct() {
        // 提高PHP限制 - 增强批量处理能力
        @ini_set('upload_max_filesize', '64M');
        @ini_set('post_max_size', '64M');
        @ini_set('max_execution_time', '0'); // 无限制执行时间
        @ini_set('memory_limit', '512M'); // 增加内存限制
        @ini_set('max_input_time', '600'); // 增加输入时间限制
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_bulk_upload_products', array($this, 'handle_bulk_upload'));
        add_action('wp_ajax_upload_product_images', array($this, 'handle_image_upload'));
        add_action('wp_ajax_upload_zip_images', array($this, 'handle_zip_upload'));
        add_action('wp_ajax_apply_watermark_to_all_images', array($this, 'handle_batch_watermark'));
        add_action('wp_ajax_reset_watermark_batch', array($this, 'handle_reset_watermark_batch'));
        add_action('wp_ajax_translate_text', array($this, 'handle_translation'));
        add_action('wp_ajax_preview_categories', array($this, 'handle_category_preview'));
        add_action('wp_ajax_test_attributes', array($this, 'handle_test_attributes'));
        add_action('wp_ajax_test_attribute_terms', array($this, 'handle_test_attribute_terms'));
        add_action('wp_ajax_force_register_taxonomies', array($this, 'handle_force_register_taxonomies'));
        
        // 确保属性分类法在需要时被注册
        add_action('init', array($this, 'register_product_attribute_taxonomies'));
        
        // 确保我们的属性是公开可见的
        add_action('init', array($this, 'ensure_attributes_are_public'), 20);
        
        
        // 插件激活时的钩子
        register_activation_hook(__FILE__, array($this, 'plugin_activation'));
    }
    
    /**
     * 注册产品属性分类法
     */
    public function register_product_attribute_taxonomies() {
        // 获取所有WooCommerce属性
        $attribute_taxonomies = wc_get_attribute_taxonomies();
        
        if (!empty($attribute_taxonomies)) {
            foreach ($attribute_taxonomies as $attribute) {
                $taxonomy_name = wc_attribute_taxonomy_name($attribute->attribute_name);
                
                if (!taxonomy_exists($taxonomy_name)) {
                    // 检查是否是我们的特殊属性
                    $is_our_attribute = in_array($attribute->attribute_name, array(
                        'brand', 'country-of-origin', 'shelf-life', 'storage-method'
                    ));
                    
                    $args = array(
                        'labels' => array(
                            'name' => $attribute->attribute_label,
                            'singular_name' => $attribute->attribute_label,
                            'menu_name' => $attribute->attribute_label,
                            'all_items' => '所有 ' . $attribute->attribute_label,
                            'edit_item' => '编辑 ' . $attribute->attribute_label,
                            'view_item' => '查看 ' . $attribute->attribute_label,
                            'update_item' => '更新 ' . $attribute->attribute_label,
                            'add_new_item' => '添加新 ' . $attribute->attribute_label,
                            'new_item_name' => '新 ' . $attribute->attribute_label . ' 名称',
                            'search_items' => '搜索 ' . $attribute->attribute_label,
                            'popular_items' => '热门 ' . $attribute->attribute_label,
                            'not_found' => '未找到 ' . $attribute->attribute_label,
                        ),
                        'hierarchical' => false,
                        'show_ui' => $is_our_attribute ? true : false,  // 我们的属性显示UI
                        'show_admin_column' => $is_our_attribute ? true : false, // 在产品列表显示
                        'query_var' => true,
                        'rewrite' => array(
                            'slug' => $taxonomy_name,
                            'with_front' => false,
                        ),
                        'show_in_nav_menus' => false,
                        'public' => $attribute->attribute_public ? true : false,
                        'publicly_queryable' => $attribute->attribute_public ? true : false,
                        'show_in_menu' => false, // 不在主菜单显示
                        'show_tagcloud' => false,
                        'capabilities' => array(
                            'manage_terms' => 'manage_product_terms',
                            'edit_terms'   => 'edit_product_terms',
                            'delete_terms' => 'delete_product_terms',
                            'assign_terms' => 'assign_product_terms',
                        ),
                    );
                    
                    register_taxonomy($taxonomy_name, array('product'), $args);
                    
                    if ($is_our_attribute) {
                        error_log('WooBulkUpload: 注册产品属性分类法 - ' . $taxonomy_name . ' (' . $attribute->attribute_label . ')');
                    }
                }
            }
        }
        
        // 强制刷新重写规则
        flush_rewrite_rules(false);
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            '批量上传产品',
            '批量上传',
            'manage_woocommerce',
            'woo-bulk-upload',
            array($this, 'admin_page')
        );
    }
    
    public function enqueue_scripts($hook) {
        if ($hook !== 'woocommerce_page_woo-bulk-upload') {
            return;
        }
        
        wp_enqueue_script('jquery');
        wp_enqueue_media();
        
        // 添加 XLSX 处理库
        wp_enqueue_script('xlsx-lib', 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js', array(), '0.18.5', true);
        
        wp_enqueue_script('woo-bulk-upload', plugin_dir_url(__FILE__) . 'assets/bulk-upload.js', array('jquery', 'xlsx-lib'), '2.2.0', true);
        wp_enqueue_style('woo-bulk-upload', plugin_dir_url(__FILE__) . 'assets/bulk-upload.css', array(), '2.2.0');
        
        wp_localize_script('woo-bulk-upload', 'woo_bulk_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woo_bulk_upload_nonce')
        ));
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>WooCommerce 批量上传产品</h1>
            
            <div class="">
                <!-- 文件上传区域 -->
                <div class="upload-section">
                    <h2>1. 上传产品数据文件 (XLSX 格式)</h2>
                    <div class="file-upload-area">
                        <div class="">
                            <input type="file" id="xlsx-file" accept=".xlsx,.xls" />
                            <button type="button" id="upload-xlsx" class="button button-primary">📊 上传 XLSX 文件</button>
                        </div>
                    </div>
                </div>
                
                <!-- 图片上传区域 -->
                <div class="upload-section">
                    <h2>2. 批量上传产品图片</h2>
                    
                    <!-- 水印设置区域 -->
                    <div class="watermark-settings-section">
                        <h4>🎨 水印设置</h4>
                        <div class="watermark-options">
                            <label class="watermark-option">
                                <input type="checkbox" id="auto-watermark" checked>
                                <span class="checkmark"></span>
                                <strong>自动添加水印</strong>
                                <small>上传时自动为图片添加双水印</small>
                            </label>
                            <div class="watermark-info">
                                <p class="description">
                                    💡 使用固定水印图片（assets/watermark.png）为图片添加双水印<br>
                                    📍 水印位置：右下角 + 左上角，透明度40%，自适应大小<br>
                                    🔄 如需更换水印，请直接替换 assets/watermark.png 文件
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="image-upload-area">
                        <div class="upload-methods">
                            <div class="upload-method">
                                <h4>方法一：上传 ZIP 文件 (推荐)</h4>
                                <input type="file" id="zip-file" accept=".zip" />
                                <button type="button" id="upload-zip" class="button button-primary">📦 上传 ZIP 文件</button>
                                <p class="description">
                                    ZIP 文件中的图片文件名应与 XLSX 中的图片文件名对应<br>
                                    支持文件夹结构，如：产品SKU/图片1.jpg, 产品SKU/图片2.jpg
                                </p>
                            </div>
                            <div class="upload-method">
                                <h4>方法二：从本地上传图片文件</h4>
                                <input type="file" id="local-images" accept="image/*" multiple />
                                <button type="button" id="upload-local-images" class="button button-primary">📤 上传图片</button>
                                <p class="description">
                                    选择多个图片文件直接上传到媒体库
                                </p>
                            </div>
                        </div>
                        
                        <!-- 批量水印功能 -->
                        <div class="watermark-section">
                            <h4>批量水印处理</h4>
                            <p class="description">
                                为已上传的图片批量添加或重新添加水印
                            </p>
                            <div class="watermark-actions">
                                <button type="button" id="batch-watermark" class="button button-secondary">🎨 批量添加双水印</button>
                                <button type="button" id="reset-watermark-batch" class="button button-secondary">🔄 重置批量处理状态</button>
                            </div>
                            <p class="description">
                                <strong>注意：</strong>批量水印处理会覆盖原图片（此操作不可逆）<br>
                                如果批量处理卡死，可点击"重置批量处理状态"按钮重新开始
                            </p>
                        </div>
                        
                        <div id="uploaded-images-list"></div>
                    </div>
                </div>
                
                <!-- 预览区域 -->
                <div class="upload-section">
                    <h2>3. 产品预览</h2>
                    <div id="product-preview"></div>
                    
                
                    
                    <!-- 翻译功能 -->
                    <div class="translation-section" style="display:none;">
                        <h3>🌐 一键翻译功能</h3>
                        <div class="translation-hint">
                            选择要翻译的字段后，表格中对应的列将高亮显示（黄色背景），方便您确认翻译范围。翻译后悬停查看原文和译文对比。
                        </div>

                        <div class="translation-options">
                            <div class="translation-settings">
                                <label>
                                    <input type="checkbox" id="translate-name" checked> 翻译产品名称
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-description" checked> 翻译产品描述
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-category" checked> 翻译产品分类
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-tags" checked> 翻译标签
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-short-description" checked> 翻译产品的简短描述
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-shelf-life" checked> 翻译保质期
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-storage-method" checked> 翻译存放方式
                                </label>
                                <label>
                                    <input type="checkbox" id="translate-country-of-origin" checked> 翻译原产国
                                </label>
                            </div>
                            <div class="translation-service">
                                <label for="translation-service">翻译服务:</label>
                                <select id="translation-service">
                                    <option value="google">Google 翻译</option>
                                </select>
                            </div>
                            <div class="translation-actions">
                                <button type="button" id="translate-products" class="button button-secondary">🌐 开始翻译</button>
                                <div class="download-translated-files" style="display:none;">
                                    <button type="button" id="download-translated-xlsx" class="button button-primary">📥 下载翻译后的 XLSX 文件</button>
                                </div>
                            </div>
                        </div>
                        <div id="translation-progress" style="display:none;">
                            <div class="progress-bar">
                                <div class="progress-fill"></div>
                            </div>
                            <div class="progress-text">翻译进度: 0%</div>
                        </div>
                    </div>
                    
                    <div class="create-products-buttons" style="display:none;">
                        <button type="button" id="create-products-chinese" class="button button-primary">🇨🇳 创建产品（中文）</button>
                        <button type="button" id="create-products-english" class="button button-secondary" style="display:none;">🇺🇸 创建产品（英文）</button>
                    </div>
                </div>
                
                <!-- 进度区域 -->
                <div class="upload-section">
                    <div id="upload-progress" style="display:none;">
                        <div class="progress-bar">
                            <div class="progress-fill"></div>
                        </div>
                        <div class="progress-text">0%</div>
                    </div>
                </div>
                
                <!-- 结果区域 -->
                <div class="upload-section">
                    <div id="upload-results"></div>
                </div>
                <!-- 模板下载 -->
        <div class="template-download upload-section">
            <h2>📥 XLSX 模板下载</h2>
            <div>
                <button type="button" id="download-xlsx-template" class="button button-primary button-large">📊 下载 XLSX 模板文件</button>
            </div>
        </div>
        
        <!-- 强制注册分类法和测试功能 -->
        <div class="taxonomy-management upload-section">
            <h2>🔧 分类法管理</h2>
            <div>
                <button type="button" id="force-register-taxonomies" class="button button-secondary">强制注册分类法</button>
                <button type="button" id="test-attributes" class="button button-secondary">测试属性创建</button>
                <button type="button" id="test-attribute-terms" class="button button-secondary">测试属性项创建</button>
            </div>
            <div id="taxonomy-results" style="margin-top: 10px; padding: 10px; background: #f5f5f5; border-radius: 3px; display: none;"></div>
        </div>
        
            </div>
        </div>
        
        <!-- 长期合作信息 -->
        <div class="cooperation-info">
            <div class="cooperation-content">
                <div class="cooperation-icon">🤝</div>
                <div class="cooperation-text">
                    <h4>长期合作</h4>
                    <p>如需定制开发或技术支持，欢迎联系</p>
                    <div class="contact-info">
                        <span class="wechat-label">微信号：</span>
                        <span class="wechat-id">un_joli_chats</span>
                        <button type="button" class="copy-wechat" onclick="copyWechatId()">📋 复制</button>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        function copyWechatId() {
            const wechatId = 'un_joli_chats';
            
            // 尝试使用现代的 Clipboard API
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(wechatId).then(function() {
                    showCopySuccess();
                }).catch(function() {
                    fallbackCopyTextToClipboard(wechatId);
                });
            } else {
                // 回退到传统方法
                fallbackCopyTextToClipboard(wechatId);
            }
        }
        
        function fallbackCopyTextToClipboard(text) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.top = "0";
            textArea.style.left = "0";
            textArea.style.position = "fixed";
            textArea.style.opacity = "0";
            
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showCopySuccess();
                } else {
                    showCopyError();
                }
            } catch (err) {
                showCopyError();
            }
            
            document.body.removeChild(textArea);
        }
        
        function showCopySuccess() {
            const button = document.querySelector('.copy-wechat');
            const originalText = button.innerHTML;
            button.innerHTML = '✅ 已复制';
            button.style.background = '#28a745';
            button.style.borderColor = '#28a745';
            
            setTimeout(function() {
                button.innerHTML = originalText;
                button.style.background = '';
                button.style.borderColor = '';
            }, 2000);
        }
        
        function showCopyError() {
            const button = document.querySelector('.copy-wechat');
            const originalText = button.innerHTML;
            button.innerHTML = '❌ 复制失败';
            button.style.background = '#dc3545';
            button.style.borderColor = '#dc3545';
            
            setTimeout(function() {
                button.innerHTML = originalText;
                button.style.background = '';
                button.style.borderColor = '';
            }, 2000);
            
            // 显示手动复制提示
            alert('自动复制失败，请手动复制微信号：un_joli_chats');
        }
        </script>
        
        <?php
    }
    
    public function handle_bulk_upload() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        $products_data = json_decode(stripslashes($_POST['products']), true);
        $language = sanitize_text_field($_POST['language']) ?: 'chinese';
        
        // 调试：记录接收到的产品数据
        error_log('WooBulkUpload: 接收到的产品数据: ' . print_r($products_data, true));
        
        // 调试：检查是否有分类数据
        $has_category_data = false;
        foreach ($products_data as $index => $product) {
            if (!empty($product['categories'])) {
                $has_category_data = true;
                error_log('WooBulkUpload: 产品 ' . ($index + 1) . ' 有分类数据: ' . $product['categories']);
                break;
            }
        }
        
        if (!$has_category_data) {
            error_log('WooBulkUpload: 接收到的产品数据中没有分类信息');
        }
        
        // 批量预创建所有分类
        $category_result = $this->batch_create_categories($products_data);
        
        $results = array();
        
        foreach ($products_data as $product_data) {
            $result = $this->create_product($product_data, $language);
            $results[] = $result;
        }
        
        // 添加分类创建信息到结果中
        $summary = array(
            'products' => $results,
            'categories_created' => count($category_result['created']),
            'categories_failed' => count($category_result['failed']),
            'category_list' => array_keys($category_result['created']),
            'failed_categories' => $category_result['failed']
        );
        
        wp_send_json_success($summary);
    }
    
    private function create_product($data, $language = 'chinese') {
        try {
            // 创建单个产品
            $product = new WC_Product_Simple();
            
            // 基本信息 - 优先使用英文产品名称
            $product_name = isset($data['name_en']) && !empty(trim($data['name_en'])) ? trim($data['name_en']) : $data['name'];
            $product->set_name($product_name);
            $product->set_description($data['description']);
            $product->set_short_description($data['short_description'] ?? '');
            $product->set_sku($data['sku']);
            $product->set_status('publish');
            $product->set_manage_stock(false); // 关闭库存跟踪
            $product->set_stock_status('instock'); // 设置库存状态为有货
            
            // 设置产品价格
            if (!empty($data['price'])) {
                $product->set_regular_price($data['price']);
            }
            
            // 分类处理 - 使用增强的分类处理逻辑
            $category_ids = $this->get_product_category_ids($data);
            if (!empty($category_ids)) {
                $product->set_category_ids($category_ids);
            }
            
            $product_id = $product->save();
            
            // 设置标签
            if (!empty($data['tags'])) {
                $tags = explode(',', $data['tags']);
                $tag_ids = array();
                foreach ($tags as $tag_name) {
                    $tag_name = trim($tag_name);
                    if (!empty($tag_name)) {
                        $tag = get_term_by('name', $tag_name, 'product_tag');
                        if (!$tag) {
                            $tag_result = wp_insert_term($tag_name, 'product_tag');
                            if (!is_wp_error($tag_result)) {
                                $tag_ids[] = $tag_result['term_id'];
                            }
                        } else {
                            $tag_ids[] = $tag->term_id;
                        }
                    }
                }
                if (!empty($tag_ids)) {
                    wp_set_object_terms($product_id, $tag_ids, 'product_tag');
                }
            }
            
            // 设置产品属性
            error_log('WooBulkUpload: 开始设置产品属性，产品ID: ' . $product_id);
            error_log('WooBulkUpload: 产品数据: ' . print_r($data, true));
            $this->set_product_attributes($product_id, $data);
            
            // 验证属性设置结果
            $this->verify_product_attributes($product_id);
            
            // 处理图片
            $attached_images = 0;
            if (!empty($data['images'])) {
                $attached_images = $this->attach_images_to_product($product_id, $data['images']);
            }
            
            $language_label = $language === 'english' ? '英文' : '中文';
            $message = $language_label . '产品创建成功';
            if ($attached_images > 0) {
                $message .= '，已关联 ' . $attached_images . ' 张图片';
            } else if (!empty($data['images'])) {
                $message .= '，但未找到匹配的图片';
            }
            
            return array(
                'success' => true,
                'product_id' => $product_id,
                'name' => $data['name'],
                'message' => $message,
                'language' => $language,
                'images_attached' => $attached_images
            );
            
        } catch (Exception $e) {
            $language_label = $language === 'english' ? '英文' : '中文';
            return array(
                'success' => false,
                'name' => $data['name'],
                'message' => $language_label . '产品创建失败: ' . $e->getMessage(),
                'language' => $language
            );
        }
    }
    
    /**
     * 解析分类字符串，支持多个分类和无限层级
     * 格式：分类1 > 子分类1 > 子子分类1, 分类2, 分类3 > 子分类3
     */
    private function parse_categories($category_string) {
        if (empty($category_string)) {
            return array();
        }
        
        $categories = array();
        
        // 按逗号分割多个分类
        $category_groups = explode(',', $category_string);
        
        foreach ($category_groups as $category_group) {
            $category_group = trim($category_group);
            if (empty($category_group)) {
                continue;
            }
            
            // 按 > 分割层级
            $category_parts = explode('>', $category_group);
            $category_parts = array_map('trim', $category_parts);
            $category_parts = array_filter($category_parts); // 移除空元素
            
            if (!empty($category_parts)) {
                $categories[] = $category_parts;
            }
        }
        
        return $categories;
    }
    
    /**
     * 创建分类层级，支持无限层级
     */
    private function create_category_hierarchy($category_parts) {
        $parent_id = 0;
        $category_ids = array();
        $full_path = '';
        
        foreach ($category_parts as $index => $category_name) {
            $category_name = trim($category_name);
            if (empty($category_name)) {
                continue;
            }
            
            $full_path .= ($full_path ? ' > ' : '') . $category_name;
            
            // 检查是否存在同名分类（在相同父级下）
            $existing_terms = get_terms(array(
                'taxonomy' => 'product_cat',
                'name' => $category_name,
                'parent' => $parent_id,
                'hide_empty' => false
            ));
            
            if (!empty($existing_terms) && !is_wp_error($existing_terms)) {
                $category_id = $existing_terms[0]->term_id;
            } else {
                // 创建新分类
                $result = wp_insert_term($category_name, 'product_cat', array(
                    'parent' => $parent_id
                ));
                
                if (is_wp_error($result)) {
                    error_log('WooBulkUpload: 创建分类失败 - ' . $full_path . ': ' . $result->get_error_message());
                    return array(); // 如果创建失败，返回空数组
                }
                
                $category_id = $result['term_id'];
                error_log('WooBulkUpload: 成功创建分类 - ' . $full_path . ' (ID: ' . $category_id . ')');
            }
            
            $category_ids[] = $category_id;
            $parent_id = $category_id; // 下一级的父ID
        }
        
        return $category_ids;
    }
    
    /**
     * 批量预创建分类，支持多个分类和无限层级
     */
    private function batch_create_categories($products_data) {
        $categories_created = array();
        $categories_failed = array();
        $all_category_paths = array();
        
        // 调试：记录进入分类创建函数
        error_log('WooBulkUpload: 开始批量创建分类');
        
        // 收集所有分类路径
        foreach ($products_data as $product_data) {
            if (!empty($product_data['categories'])) {
                error_log('WooBulkUpload: 处理产品分类数据: ' . $product_data['categories']);
                $category_groups = $this->parse_categories($product_data['categories']);
                error_log('WooBulkUpload: 解析后的分类组: ' . print_r($category_groups, true));
                
                foreach ($category_groups as $category_parts) {
                    $full_path = implode(' > ', $category_parts);
                    if (!in_array($full_path, $all_category_paths)) {
                        $all_category_paths[] = $full_path;
                        error_log('WooBulkUpload: 添加分类路径到创建列表: ' . $full_path);
                    }
                }
            }
        }
        
        // 调试：显示收集到的所有分类路径
        error_log('WooBulkUpload: 收集到的所有分类路径: ' . print_r($all_category_paths, true));
        
        // 创建所有分类
        foreach ($all_category_paths as $category_path) {
            $category_parts = explode(' > ', $category_path);
            $category_ids = $this->create_category_hierarchy($category_parts);
            
            if (!empty($category_ids)) {
                $categories_created[$category_path] = end($category_ids); // 使用最深层的分类ID
            } else {
                $categories_failed[] = $category_path;
            }
        }
        
        return array(
            'created' => $categories_created,
            'failed' => $categories_failed
        );
    }
    
    /**
     * 获取产品的所有分类ID
     */
    private function get_product_category_ids($product_data) {
        $category_ids = array();
        
        if (empty($product_data['categories'])) {
            return $category_ids;
        }
        
        $category_groups = $this->parse_categories($product_data['categories']);
        
        foreach ($category_groups as $category_parts) {
            $hierarchy_ids = $this->create_category_hierarchy($category_parts);
            if (!empty($hierarchy_ids)) {
                // 只使用最深层的分类ID
                $category_ids[] = end($hierarchy_ids);
            }
        }
        
        return array_unique($category_ids);
    }
    
    private function attach_images_to_product($product_id, $image_filenames) {
        $image_ids = array();
        
        foreach ($image_filenames as $filename) {
            $filename = trim($filename);
            if (empty($filename)) continue;
            
            // 尝试多种匹配方式
            $attachment_id = $this->get_attachment_by_filename($filename);
            
            // 如果直接匹配失败，尝试去掉扩展名匹配
            if (!$attachment_id) {
                $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
                $attachment_id = $this->get_attachment_by_filename($name_without_ext);
            }
            
            if ($attachment_id) {
                $image_ids[] = $attachment_id;
            }
        }
        
        if (!empty($image_ids)) {
            // 设置第一张图片为特色图片
            set_post_thumbnail($product_id, $image_ids[0]);
            
            // 设置产品图库（包含所有图片，包括特色图片）
            if (count($image_ids) > 1) {
                update_post_meta($product_id, '_product_image_gallery', implode(',', array_slice($image_ids, 1)));
            }
        }
        
        return count($image_ids);
    }
    
    private function get_attachment_by_filename($filename) {
        global $wpdb;
        
        // 去掉文件扩展名
        $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
        
        // 尝试多种匹配方式
        $queries = array(
            // 按文件名匹配（不含扩展名）
            $wpdb->prepare("
                SELECT ID FROM {$wpdb->posts} 
                WHERE post_type = 'attachment' 
                AND post_title = %s
            ", $name_without_ext),
            
            // 按完整文件名匹配
            $wpdb->prepare("
                SELECT ID FROM {$wpdb->posts} 
                WHERE post_type = 'attachment' 
                AND post_title = %s
            ", $filename),
            
            // 按 meta 值匹配原始文件名
            $wpdb->prepare("
                SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = 'attachment' 
                AND pm.meta_key = '_wp_attached_file'
                AND pm.meta_value LIKE %s
            ", '%' . $filename),
            
            // 模糊匹配文件名
            $wpdb->prepare("
                SELECT ID FROM {$wpdb->posts} 
                WHERE post_type = 'attachment' 
                AND post_title LIKE %s
            ", '%' . $name_without_ext . '%')
        );
        
        foreach ($queries as $query) {
            $attachment = $wpdb->get_var($query);
            if ($attachment) {
                return $attachment;
            }
        }
        
        return false;
    }
    
    public function handle_image_upload() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }

        // 提高处理限制
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
        
        $uploaded_files = array();
        $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] === 'true';
        $auto_watermark = isset($_POST['auto_watermark']) && $_POST['auto_watermark'] === 'true';
        
        if (!empty($_FILES['images'])) {
            $files = $_FILES['images'];
            $total_files = count($files['name']);
            
            for ($i = 0; $i < $total_files; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file = array(
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i]
                    );
                    
                    $result = $this->upload_single_image($file, $overwrite, $auto_watermark);
                    
                    if ($result) {
                        $uploaded_files[] = $result;
                    }
                }
            }
        }
        
        wp_send_json_success($uploaded_files);
    }

    /**
     * 上传单个图片文件
     */
    private function upload_single_image($file, $overwrite = false, $auto_watermark = true) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        try {
            // 检查是否需要覆盖现有文件
            $existing_attachment_id = null;
            if ($overwrite) {
                $existing_attachment_id = $this->find_existing_attachment($file['name']);
            }
            
            $overwritten = false;
            $watermarked = false;
            
            if ($overwrite && $existing_attachment_id) {
                // 覆盖现有文件
                $existing_file_path = get_attached_file($existing_attachment_id);
                
                if ($existing_file_path && file_exists($existing_file_path)) {
                    @unlink($existing_file_path);
                    
                    if (move_uploaded_file($file['tmp_name'], $existing_file_path)) {
                        if ($auto_watermark && $this->add_watermark_to_image($existing_file_path)) {
                            $watermarked = true;
                        }
                        
                        wp_update_attachment_metadata($existing_attachment_id, 
                            wp_generate_attachment_metadata($existing_attachment_id, $existing_file_path));
                        
                        $overwritten = true;
                        $attachment_id = $existing_attachment_id;
                    } else {
                        return false;
                    }
                } else {
                    return false;
                }
            } else {
                // 正常上传新文件
                $attachment_id = media_handle_sideload($file, 0);
                
                if (is_wp_error($attachment_id)) {
                    return false;
                }
                
                // 添加水印
                if ($auto_watermark) {
                    $image_path = get_attached_file($attachment_id);
                    if ($this->add_watermark_to_image($image_path)) {
                        $watermarked = true;
                        wp_update_attachment_metadata($attachment_id, 
                            wp_generate_attachment_metadata($attachment_id, $image_path));
                    }
                }
            }
            
            return array(
                'id' => $attachment_id,
                'filename' => $file['name'],
                'url' => wp_get_attachment_url($attachment_id),
                'overwritten' => $overwritten,
                'watermarked' => $watermarked,
                'file_size' => $this->format_file_size($file['size'])
            );
            
        } catch (Exception $e) {
            error_log('WooBulkUpload: 上传图片异常 - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 查找现有的附件
     */
    private function find_existing_attachment($filename) {
        global $wpdb;
        
        // 去掉文件扩展名进行匹配
        $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
        
        // 尝试多种匹配方式
        $queries = array(
            // 按文件名匹配（不含扩展名）
            $wpdb->prepare("
                SELECT ID FROM {$wpdb->posts} 
                WHERE post_type = 'attachment' 
                AND post_title = %s
                ORDER BY ID DESC
                LIMIT 1
            ", $name_without_ext),
            
            // 按完整文件名匹配
            $wpdb->prepare("
                SELECT ID FROM {$wpdb->posts} 
                WHERE post_type = 'attachment' 
                AND post_title = %s
                ORDER BY ID DESC
                LIMIT 1
            ", $filename),
            
            // 按 meta 值匹配原始文件名
            $wpdb->prepare("
                SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = 'attachment' 
                AND pm.meta_key = '_wp_attached_file'
                AND pm.meta_value LIKE %s
                ORDER BY p.ID DESC
                LIMIT 1
            ", '%' . $filename)
        );
        
        foreach ($queries as $query) {
            $attachment_id = $wpdb->get_var($query);
            if ($attachment_id) {
                return $attachment_id;
            }
        }
        
        return null;
    }

    /**
     * 上传图片并支持覆盖
     */
    private function upload_image_with_overwrite($file, $existing_attachment_id = null, $overwrite = false, $auto_watermark = true) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $overwritten = false;
        $watermarked = false;
        
        try {
            if ($overwrite && $existing_attachment_id) {
                // 覆盖现有文件
                $existing_file_path = get_attached_file($existing_attachment_id);
                
                if ($existing_file_path && file_exists($existing_file_path)) {
                    // 备份原文件路径信息
                    $upload_dir = wp_upload_dir();
                    $relative_path = str_replace($upload_dir['basedir'] . '/', '', $existing_file_path);
                    
                    // 删除现有文件
                    @unlink($existing_file_path);
                    
                    // 移动新文件到原位置
                    if (move_uploaded_file($file['tmp_name'], $existing_file_path)) {
                        // 根据用户选择决定是否添加水印
                        if ($auto_watermark && $this->add_watermark_to_image($existing_file_path)) {
                            $watermarked = true;
                        }
                        
                        // 更新附件元数据
                        wp_update_attachment_metadata($existing_attachment_id, 
                            wp_generate_attachment_metadata($existing_attachment_id, $existing_file_path));
                        
                        $overwritten = true;
                        
                        return array(
                            'attachment_id' => $existing_attachment_id,
                            'overwritten' => $overwritten,
                            'watermarked' => $watermarked
                        );
                    }
                }
            }
            
            // 正常上传新文件
            $attachment_id = media_handle_sideload($file, 0);
            
            if (is_wp_error($attachment_id)) {
                error_log('WooBulkUpload: 文件上传失败 - ' . $attachment_id->get_error_message());
                return false;
            }
            
            // 获取上传后的图片路径并根据用户选择决定是否添加水印
            $image_path = get_attached_file($attachment_id);
            if ($auto_watermark && $this->add_watermark_to_image($image_path)) {
                $watermarked = true;
                // 更新图片元数据
                wp_update_attachment_metadata($attachment_id, 
                    wp_generate_attachment_metadata($attachment_id, $image_path));
            }
            
            return array(
                'attachment_id' => $attachment_id,
                'overwritten' => $overwritten,
                'watermarked' => $watermarked
            );
            
        } catch (Exception $e) {
            error_log('WooBulkUpload: 上传图片异常 - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 格式化文件大小
     */
    private function format_file_size($bytes) {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' B';
        }
    }
    
    private function calculate_watermark_position($image_width, $image_height, $watermark_width, $watermark_height, $position, $margin) {
        $x = 0;
        $y = 0;
        
        switch ($position) {
            case 'top-left':
                $x = $margin;
                $y = $margin;
                break;
            case 'top-right':
                $x = $image_width - $watermark_width - $margin;
                $y = $margin;
                break;
            case 'bottom-left':
                $x = $margin;
                $y = $image_height - $watermark_height - $margin;
                break;
            case 'bottom-right':
                $x = $image_width - $watermark_width - $margin;
                $y = $image_height - $watermark_height - $margin;
                break;
            case 'center':
                // 计算中心位置
                $x = ($image_width - $watermark_width) / 2;
                $y = ($image_height - $watermark_height) / 2;
                break;
            default:
                // 默认使用中心位置
                $x = ($image_width - $watermark_width) / 2;
                $y = ($image_height - $watermark_height) / 2;
                break;
        }
        
        return array('x' => $x, 'y' => $y);
    }
    
    private function set_image_opacity($image, $opacity) {
        $width = imagesx($image);
        $height = imagesy($image);
        
        // 创建新图像，确保保留透明通道
        $new_image = imagecreatetruecolor($width, $height);
        
        // 设置透明背景 - 关键修复
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        
        // 将原始图像的所有像素复制到新图像，并应用透明度
        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                // 获取原始像素的颜色和alpha值
                $pixel_color = imagecolorat($image, $x, $y);
                $alpha = ($pixel_color >> 24) & 0x7F;
                $r = ($pixel_color >> 16) & 0xFF;
                $g = ($pixel_color >> 8) & 0xFF;
                $b = $pixel_color & 0xFF;
                
                // 如果原始像素是完全透明的，设置为透明
                if ($alpha == 127) {
                    $new_color = imagecolorallocatealpha($new_image, 0, 0, 0, 127);
                    imagesetpixel($new_image, $x, $y, $new_color);
                } else {
                    // 计算新的alpha值，保持原始透明度并应用额外的透明度
                    $new_alpha = $alpha + ((127 - $alpha) * (1 - $opacity));
                    $new_alpha = min(127, max(0, round($new_alpha)));
                    
                    // 创建新的颜色
                    $new_color = imagecolorallocatealpha($new_image, $r, $g, $b, $new_alpha);
                    imagesetpixel($new_image, $x, $y, $new_color);
                }
            }
        }
        
        return $new_image;
    }
    
    
    /**
     * 支持透明度的图片合并函数
     * 这个函数正确处理PNG透明通道
     */
    private function imagecopymerge_alpha($dst_im, $src_im, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h, $pct) {
        // 获取源图片的宽度和高度
        $w = imagesx($src_im);
        $h = imagesy($src_im);
        
        // 逐像素合并，正确处理alpha通道
        for ($x = 0; $x < $w; $x++) {
            for ($y = 0; $y < $h; $y++) {
                // 获取源图像的像素
                $src_pixel = imagecolorat($src_im, $x, $y);
                $src_alpha = ($src_pixel >> 24) & 0x7F;
                
                // 如果源像素完全透明，跳过
                if ($src_alpha == 127) {
                    continue;
                }
                
                $src_r = ($src_pixel >> 16) & 0xFF;
                $src_g = ($src_pixel >> 8) & 0xFF;
                $src_b = $src_pixel & 0xFF;
                
                // 获取目标图像的像素
                $dst_pixel = imagecolorat($dst_im, $dst_x + $x, $dst_y + $y);
                $dst_r = ($dst_pixel >> 16) & 0xFF;
                $dst_g = ($dst_pixel >> 8) & 0xFF;
                $dst_b = $dst_pixel & 0xFF;
                
                // 计算合并后的alpha值（考虑pct参数）
                $opacity = (1 - ($src_alpha / 127)) * ($pct / 100);
                
                // 混合颜色
                $out_r = round($src_r * $opacity + $dst_r * (1 - $opacity));
                $out_g = round($src_g * $opacity + $dst_g * (1 - $opacity));
                $out_b = round($src_b * $opacity + $dst_b * (1 - $opacity));
                
                // 设置合并后的像素
                $out_color = imagecolorallocate($dst_im, $out_r, $out_g, $out_b);
                imagesetpixel($dst_im, $dst_x + $x, $dst_y + $y, $out_color);
            }
        }
    }
    
    private function add_watermark_to_image($image_path, $settings = array()) {
        try {
            // 检查内存使用情况
            $memory_limit = ini_get('memory_limit');
            $memory_usage = memory_get_usage(true);
            error_log('水印处理开始 - 内存限制: ' . $memory_limit . ', 当前使用: ' . round($memory_usage / 1024 / 1024, 2) . 'MB');
            
            // 调整水印设置，保持比例和透明度
            $settings = array(
                // 自动计算的自适应值
                'margin_percent' => 10, // 增大间距，让水印更清晰地显示
                'watermark_size_percent' => 30, // 适中的水印大小
                'margin' => 50,
                'opacity' => 40, // 70%不透明度（30%透明）
                'position1' => 'bottom-right', // 第一个水印放在右下角
                'position2' => 'top-left' // 第二个水印放在左上角
            );  
            
            // 使用固定的水印文件
            $watermark_path = plugin_dir_path(__FILE__) . 'assets/watermark.png';
            if (!file_exists($watermark_path)) {
                error_log('水印文件不存在: ' . $watermark_path);
                return false;
            }
            
            // 检查图片文件大小
            $file_size = filesize($image_path);
            if ($file_size > 15 * 1024 * 1024) { // 跳过大于15MB的文件
                error_log('跳过过大图片文件: ' . basename($image_path) . ' (' . round($file_size / 1024 / 1024, 2) . 'MB)');
                return false;
            }
            
            // 获取图片信息
            $image_info = getimagesize($image_path);
            if (!$image_info) {
                error_log('无法获取图片信息: ' . $image_path);
                return false;
            }
            
            $image_width = $image_info[0];
            $image_height = $image_info[1];
            $image_type = $image_info[2];
            
            // 检查图片尺寸，跳过过大的图片
            if ($image_width > 4000 || $image_height > 4000) {
                error_log('跳过尺寸过大的图片: ' . basename($image_path) . ' (' . $image_width . 'x' . $image_height . ')');
                return false;
            }
            
            // 创建图片资源，确保保留透明通道
            $image = null;
            switch ($image_type) {
                case IMAGETYPE_JPEG:
                    $image = imagecreatefromjpeg($image_path);
                    break;
                case IMAGETYPE_PNG:
                    $image = imagecreatefrompng($image_path);
                    // 保持PNG透明通道
                    imagesavealpha($image, true);
                    imagealphablending($image, true);
                    break;
                case IMAGETYPE_GIF:
                    $image = imagecreatefromgif($image_path);
                    break;
                case IMAGETYPE_WEBP:
                    if (function_exists('imagecreatefromwebp')) {
                        $image = imagecreatefromwebp($image_path);
                    } else {
                        error_log('WebP格式不支持: ' . $image_path);
                        return false;
                    }
                    break;
                default:
                    error_log('不支持的图片类型: ' . $image_type . ' (' . $image_path . ')');
                    return false;
            }
            
            if (!$image) {
                error_log('无法创建图片资源: ' . $image_path);
                return false;
            }
            
            // 创建水印资源，确保保留透明度
            $watermark = imagecreatefrompng($watermark_path);
            if (!$watermark) {
                error_log('无法创建水印资源: ' . $watermark_path);
                imagedestroy($image);
                return false;
            }
            // 确保水印保持透明 - 关键：使用false以保留透明通道
            imagealphablending($watermark, false);
            imagesavealpha($watermark, true);
            
            // 获取水印原始尺寸
            $watermark_width = imagesx($watermark);
            $watermark_height = imagesy($watermark);
            
            // 基于图片尺寸的百分比计算水印大小
            $watermark_size_percent = $settings['watermark_size_percent'] / 100;
            
            // 计算水印的最大尺寸（基于图片的最小边）
            $max_watermark_width = (int)($image_width * $watermark_size_percent);
            $max_watermark_height = (int)($image_height * $watermark_size_percent);
            
            // 计算缩放比例
            $ratio = min(
                $max_watermark_width / $watermark_width, 
                $max_watermark_height / $watermark_height
            );
            
            // 如果需要调整大小
            if ($ratio < 1 || $ratio > 1) {
                $new_width = (int)($watermark_width * $ratio);
                $new_height = (int)($watermark_height * $ratio);
                
                $resized_watermark = imagecreatetruecolor($new_width, $new_height);
                
                // 保持PNG透明 - 关键修复
                imagealphablending($resized_watermark, false);
                imagesavealpha($resized_watermark, true);
                
                // 调整水印大小 - 在复制前保持alpha混合关闭
                imagecopyresampled($resized_watermark, $watermark, 0, 0, 0, 0, $new_width, $new_height, $watermark_width, $watermark_height);
                
                // 释放原水印资源
                imagedestroy($watermark);
                $watermark = $resized_watermark;
                
                // 更新水印尺寸
                $watermark_width = $new_width;
                $watermark_height = $new_height;
                
                error_log('水印已调整大小，新尺寸: ' . $watermark_width . 'x' . $watermark_height . ' (基于图片尺寸的' . $settings['watermark_size_percent'] . '%)');
            }
            
            // 基于图片尺寸的百分比计算水印间距
            $margin_percent = $settings['margin_percent'] / 100;
            $percent_margin = max(
                (int)($image_width * $margin_percent),
                (int)($image_height * $margin_percent)
            );
            
            // 使用百分比间距，如果百分比间距大于固定间距则使用百分比间距
            $effective_margin = max($settings['margin'], $percent_margin);
            error_log('水印间距: 固定' . $settings['margin'] . 'px, 百分比' . $percent_margin . 'px, 使用' . $effective_margin . 'px');
            
            // 计算水印位置，使用有效间距
            $position1 = $this->calculate_watermark_position($image_width, $image_height, $watermark_width, $watermark_height, $settings['position1'], $effective_margin);
            $position2 = $this->calculate_watermark_position($image_width, $image_height, $watermark_width, $watermark_height, $settings['position2'], $effective_margin);
            
            // 添加水印 - 使用支持透明度的复制方法，直接传入透明度参数
            $this->imagecopymerge_alpha($image, $watermark, $position1['x'], $position1['y'], 0, 0, $watermark_width, $watermark_height, $settings['opacity']);
            $this->imagecopymerge_alpha($image, $watermark, $position2['x'], $position2['y'], 0, 0, $watermark_width, $watermark_height, $settings['opacity']);
            
            // 保存图片，确保PNG透明通道被保留
            $result = false;
            switch ($image_type) {
                case IMAGETYPE_JPEG:
                    $result = imagejpeg($image, $image_path, 90);
                    break;
                case IMAGETYPE_PNG:
                    // 确保保存PNG时保留透明通道
                    imagealphablending($image, false);
                    imagesavealpha($image, true);
                    $result = imagepng($image, $image_path, 9);
                    break;
                case IMAGETYPE_GIF:
                    $result = imagegif($image, $image_path);
                    break;
                case IMAGETYPE_WEBP:
                    if (function_exists('imagewebp')) {
                        $result = imagewebp($image, $image_path, 90);
                    } else {
                        error_log('WebP保存不支持: ' . $image_path);
                        $result = false;
                    }
                    break;
            }
            
            if (!$result) {
                error_log('无法保存图片: ' . $image_path);
            }
            
            // 释放资源
            imagedestroy($image);
            imagedestroy($watermark);
            
            // 强制垃圾回收
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            
            // 记录内存使用情况
            $memory_usage_after = memory_get_usage(true);
            error_log('水印处理完成 - 处理后内存使用: ' . round($memory_usage_after / 1024 / 1024, 2) . 'MB');
            
            return $result;
        } catch (Exception $e) {
            error_log('添加水印时发生错误: ' . $e->getMessage() . '\n图片路径: ' . $image_path . '\n' . $e->getTraceAsString());
            
            // 确保释放资源
            if (isset($image) && is_resource($image)) {
                imagedestroy($image);
            }
            if (isset($watermark) && is_resource($watermark)) {
                imagedestroy($watermark);
            }
            
            return false;
        } catch (Error $e) {
            error_log('添加水印时发生致命错误: ' . $e->getMessage() . '\n图片路径: ' . $image_path . '\n' . $e->getTraceAsString());
            
            // 确保释放资源
            if (isset($image) && is_resource($image)) {
                imagedestroy($image);
            }
            if (isset($watermark) && is_resource($watermark)) {
                imagedestroy($watermark);
            }
            
            return false;
        }
    }
    
    private function upload_image($file, $settings = array()) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $attachment_id = media_handle_sideload($file, 0);
        
        if (is_wp_error($attachment_id)) {
            return false;
        }
        
        // 获取上传后的图片路径
        $image_path = get_attached_file($attachment_id);
        
        // 添加双水印
        $this->add_watermark_to_image($image_path, $settings);
        
        // 更新图片元数据
        wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $image_path));
        
        return $attachment_id;
    }
    
    public function handle_zip_upload() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }

        @ini_set('max_execution_time', '600');
        @ini_set('memory_limit', '512M');
        
        if (!isset($_FILES['zip_file'])) {
            wp_send_json_error('没有收到ZIP文件');
            return;
        }
        
        $error_code = $_FILES['zip_file']['error'];
        if ($error_code !== UPLOAD_ERR_OK) {
            wp_send_json_error('ZIP文件上传失败');
            return;
        }
        
        $zip_file = $_FILES['zip_file'];
        $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] === 'true';
        $auto_watermark = isset($_POST['auto_watermark']) && $_POST['auto_watermark'] === 'true';
        
        $uploaded_files = array();
        
        // 创建临时目录
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/temp_zip_' . time();
        
        if (!wp_mkdir_p($temp_dir)) {
            wp_send_json_error('无法创建临时目录');
            return;
        }
        
        if (!class_exists('ZipArchive')) {
            wp_send_json_error('服务器不支持ZIP解压功能');
            return;
        }
        
        $zip = new ZipArchive();
        $open_result = $zip->open($zip_file['tmp_name']);
        
        if ($open_result === TRUE) {
            $zip->extractTo($temp_dir);
            $zip->close();
            
            $uploaded_files = $this->process_zip_files($temp_dir, $overwrite, $auto_watermark);
            
            $this->delete_directory($temp_dir);
            
            wp_send_json_success($uploaded_files);
        } else {
            wp_send_json_error('ZIP文件解压失败');
        }
    }

    /**
     * 处理ZIP文件中的图片
     */
    private function process_zip_files($directory, $overwrite = false, $auto_watermark = true) {
        $uploaded_files = array();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $file_path = $file->getRealPath();
                $file_info = pathinfo($file_path);
                
                $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp');
                if (!in_array(strtolower($file_info['extension']), $allowed_extensions)) {
                    continue;
                }
                
                $file_size = filesize($file_path);
                if ($file_size > 15 * 1024 * 1024) {
                    continue;
                }
                
                $relative_path = str_replace($directory . DIRECTORY_SEPARATOR, '', $file_path);
                $folder_path = dirname($relative_path);
                $folder_name = ($folder_path === '.') ? '' : $folder_path;
                
                $file_array = array(
                    'name' => $file_info['basename'],
                    'type' => mime_content_type($file_path),
                    'tmp_name' => $file_path,
                    'error' => UPLOAD_ERR_OK,
                    'size' => $file_size
                );
                
                $result = $this->upload_single_image($file_array, $overwrite, $auto_watermark);
                
                if ($result) {
                    $result['folder'] = $folder_name;
                    $result['path'] = $relative_path;
                    $uploaded_files[] = $result;
                }
            }
        }
        
        return $uploaded_files;
    }
    
    public function handle_batch_watermark() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }

        // 进一步提高处理限制
        @ini_set('max_execution_time', '0'); // 无限制执行时间
        @ini_set('memory_limit', '512M'); // 增加内存限制
        
        // 获取分批处理参数
        $batch_number = intval($_POST['batch_number'] ?? 0);
        $batch_size = intval($_POST['batch_size'] ?? 3); // 减少批量大小到3张
        $total_processed = intval($_POST['total_processed'] ?? 0);
        $total_failed = intval($_POST['total_failed'] ?? 0);
        
        try {
            error_log('批量水印处理 - 批次: ' . ($batch_number + 1) . ', 批量大小: ' . $batch_size);
            
            // 使用固定水印文件，不需要额外设置
            $settings = array();
            
            global $wpdb;
            
            // 获取所有图片附件（如果是第一批，获取总数）
            if ($batch_number === 0) {
                $query = "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%' ORDER BY ID";
                $all_attachment_ids = $wpdb->get_col($query);
                error_log('获取到的图片附件总数: ' . count($all_attachment_ids));
                
                // 将所有ID存储到临时选项中，供后续批次使用
                update_option('woo_bulk_watermark_ids', $all_attachment_ids, false);
            } else {
                // 从临时选项中获取所有ID
                $all_attachment_ids = get_option('woo_bulk_watermark_ids', array());
            }
            
            $total_images = count($all_attachment_ids);
            
            if ($total_images === 0) {
                wp_send_json_success(array(
                    'processed' => $total_processed,
                    'failed' => $total_failed,
                    'total' => 0,
                    'completed' => true,
                    'message' => '没有找到需要处理的图片'
                ));
                return;
            }
            
            // 计算当前批次的起始和结束位置
            $start_index = $batch_number * $batch_size;
            $end_index = min($start_index + $batch_size, $total_images);
            
            // 检查是否已完成所有处理
            if ($start_index >= $total_images) {
                // 清理临时选项
                delete_option('woo_bulk_watermark_ids');
                
                wp_send_json_success(array(
                    'processed' => $total_processed,
                    'failed' => $total_failed,
                    'total' => $total_images,
                    'completed' => true,
                    'message' => '所有图片处理完成'
                ));
                return;
            }
            
            // 获取当前批次的图片ID
            $current_batch_ids = array_slice($all_attachment_ids, $start_index, $batch_size);
            
            $batch_processed = 0;
            $batch_failed = 0;
            
            error_log('处理批次 ' . ($batch_number + 1) . ': 图片 ' . ($start_index + 1) . '-' . $end_index . '/' . $total_images);
            
            // 处理当前批次的图片
            foreach ($current_batch_ids as $attachment_id) {
                try {
                    // 强制垃圾回收，释放内存
                    if (function_exists('gc_collect_cycles')) {
                        gc_collect_cycles();
                    }
                    
                    $image_path = get_attached_file($attachment_id);
                    
                    if (file_exists($image_path)) {
                        // 检查文件大小，跳过过大的文件
                        $file_size = filesize($image_path);
                        if ($file_size > 10 * 1024 * 1024) { // 跳过大于10MB的文件
                            error_log('跳过过大文件: ' . basename($image_path) . ' (' . round($file_size / 1024 / 1024, 2) . 'MB)');
                            $batch_failed++;
                            continue;
                        }
                        
                        if ($this->add_watermark_to_image($image_path, $settings)) {
                            // 更新图片元数据
                            wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $image_path));
                            $batch_processed++;
                            error_log('图片处理成功: ' . basename($image_path) . ' (ID: ' . $attachment_id . ')');
                        } else {
                            $batch_failed++;
                            error_log('图片水印添加失败: ' . basename($image_path) . ' (ID: ' . $attachment_id . ')');
                        }
                    } else {
                        $batch_failed++;
                        error_log('图片文件不存在: ID ' . $attachment_id);
                    }
                    
                    // 释放内存
                    unset($image_path);
                } catch (Exception $e) {
                    $batch_failed++;
                    error_log('处理图片时发生异常: ' . $e->getMessage() . ' (图片ID: ' . $attachment_id . ')');
                }
            }
            
            // 强制清理内存
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            
            $new_total_processed = $total_processed + $batch_processed;
            $new_total_failed = $total_failed + $batch_failed;
            $is_completed = $end_index >= $total_images;
            
            // 如果完成了所有处理，清理临时选项
            if ($is_completed) {
                delete_option('woo_bulk_watermark_ids');
            }
            
            error_log('批次 ' . ($batch_number + 1) . ' 处理完成: 成功 ' . $batch_processed . ', 失败 ' . $batch_failed);
            
            wp_send_json_success(array(
                'processed' => $new_total_processed,
                'failed' => $new_total_failed,
                'total' => $total_images,
                'batch_processed' => $batch_processed,
                'batch_failed' => $batch_failed,
                'current_batch' => $batch_number + 1,
                'progress_percent' => round(($end_index / $total_images) * 100, 1),
                'completed' => $is_completed,
                'next_batch' => $is_completed ? null : $batch_number + 1,
                'message' => $is_completed ? 
                    '批量水印处理完成！' : 
                    '正在处理第 ' . ($batch_number + 2) . ' 批图片...'
            ));
            
        } catch (Exception $e) {
            // 记录错误信息
            error_log('批量水印错误: ' . $e->getMessage() . '\n' . $e->getTraceAsString());
            
            // 清理临时选项
            delete_option('woo_bulk_watermark_ids');
            
            wp_send_json_error('批量水印处理失败: ' . $e->getMessage());
        }
    }
    
    public function handle_reset_watermark_batch() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        try {
            // 清理批量水印处理的临时数据
            delete_option('woo_bulk_watermark_ids');
            
            error_log('批量水印处理状态已重置');
            
            wp_send_json_success(array(
                'message' => '批量水印处理状态已重置，现在可以重新开始批量处理。'
            ));
            
        } catch (Exception $e) {
            error_log('重置批量水印状态失败: ' . $e->getMessage());
            wp_send_json_error('重置失败: ' . $e->getMessage());
        }
    }
    
    private function process_extracted_files($directory) {
        $uploaded_files = array();
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $file_path = $file->getPathname();
                $file_info = pathinfo($file_path);
                
                // 检查是否为图片文件
                $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp');
                if (in_array(strtolower($file_info['extension']), $allowed_extensions)) {
                    
                    // 创建文件数组用于上传
                    $upload_file = array(
                        'name' => $file_info['basename'],
                        'type' => mime_content_type($file_path),
                        'tmp_name' => $file_path,
                        'error' => UPLOAD_ERR_OK,
                        'size' => filesize($file_path)
                    );
                    
                    $attachment_id = $this->upload_image($upload_file);
                    
                    if ($attachment_id) {
                        // 获取相对路径作为分组信息
                        $relative_path = str_replace($directory . DIRECTORY_SEPARATOR, '', $file_path);
                        $folder_name = dirname($relative_path);
                        
                        $uploaded_files[] = array(
                            'id' => $attachment_id,
                            'filename' => $file_info['basename'],
                            'url' => wp_get_attachment_url($attachment_id),
                            'folder' => $folder_name !== '.' ? $folder_name : '',
                            'path' => $relative_path
                        );
                    }
                }
            }
        }
        
        return $uploaded_files;
    }
    
    private function delete_directory($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), array('.', '..'));
        
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            if (is_dir($path)) {
                $this->delete_directory($path);
            } else {
                unlink($path);
            }
        }
        
        return rmdir($dir);
    }
    
    public function handle_translation() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        // 使用 wp_unslash 和正确的文本处理
        $text = wp_unslash($_POST['text']);
        $texts = isset($_POST['texts']) ? json_decode(wp_unslash($_POST['texts']), true) : array();
        $service = sanitize_text_field($_POST['service']);
        $from_lang = sanitize_text_field($_POST['from_lang']) ?: 'zh';
        $to_lang = sanitize_text_field($_POST['to_lang']) ?: 'en';
        
        // 获取额外的上下文信息（如果有的话）
        $field_type = sanitize_text_field($_POST['field_type'] ?? '');
        $product_name = wp_unslash($_POST['product_name'] ?? '');
        $product_name_en = wp_unslash($_POST['product_name_en'] ?? '');
        
        // 处理批量翻译请求
        if (!empty($texts)) {
            $translated_results = array();
            
            foreach ($texts as $index => $item) {
                $item_text = isset($item['text']) ? wp_unslash($item['text']) : '';
                $item_field_type = isset($item['field_type']) ? $item['field_type'] : '';
                $item_product_name = isset($item['product_name']) ? wp_unslash($item['product_name']) : '';
                $item_product_name_en = isset($item['product_name_en']) ? wp_unslash($item['product_name_en']) : '';
                
                if (empty($item_text)) {
                    $translated_results[] = array(
                        'index' => $index,
                        'success' => false,
                        'original' => $item_text,
                        'translated' => '',
                        'error' => '文本为空'
                    );
                    continue;
                }
                
                // 确保文本是正确的 UTF-8 编码
                $item_text = mb_convert_encoding($item_text, 'UTF-8', 'auto');
                
                $translated_text = '';
                if ($item_field_type === 'description' && !empty($item_product_name)) {
                    $translated_text = $this->translate_product_description($item_text, $item_product_name, $item_product_name_en, $service, $from_lang, $to_lang);
                } else {
                    $translated_text = $this->translate_text($item_text, $service, $from_lang, $to_lang);
                }
                
                if ($translated_text) {
                    $translated_results[] = array(
                        'index' => $index,
                        'success' => true,
                        'original' => $item_text,
                        'translated' => $translated_text
                    );
                } else {
                    $translated_results[] = array(
                        'index' => $index,
                        'success' => false,
                        'original' => $item_text,
                        'translated' => '',
                        'error' => '翻译失败'
                    );
                }
            }
            
            wp_send_json_success(array(
                'type' => 'batch',
                'results' => $translated_results,
                'service' => $service
            ));
        } 
        // 处理单个翻译请求（向后兼容）
        else if (!empty($text)) {
            // 确保文本是正确的 UTF-8 编码
            $text = mb_convert_encoding($text, 'UTF-8', 'auto');
            
            // 如果是产品描述字段，构建特殊的三行格式
            if ($field_type === 'description' && !empty($product_name)) {
                $translated_text = $this->translate_product_description($text, $product_name, $product_name_en, $service, $from_lang, $to_lang);
            } else {
                $translated_text = $this->translate_text($text, $service, $from_lang, $to_lang);
            }
            
            if ($translated_text) {
                wp_send_json_success(array(
                    'original' => $text,
                    'translated' => $translated_text,
                    'service' => $service
                ));
            } else {
                wp_send_json_error('翻译失败，请稍后重试');
            }
        } else {
            wp_send_json_error('翻译文本不能为空');
        }
    }
    
    /**
     * 翻译产品描述，生成包含三行内容的格式
     */
    private function translate_product_description($description, $product_name, $product_name_en = '', $service, $from_lang = 'zh', $to_lang = 'en') {
        $description_parts = array();
        
        // 第一行：商品中文名称
        $description_parts[] = $product_name;
        
        // 第二行：商品英文名称（优先使用用户提供的，否则使用翻译结果或中文名称）
        if (!empty(trim($product_name_en))) {
            $description_parts[] = trim($product_name_en);
        } else {
            $translated_name = $this->translate_text($product_name, $service, $from_lang, $to_lang);
            if ($translated_name) {
                $description_parts[] = $translated_name;
            } else {
                // 如果翻译失败，使用原始中文名称
                $description_parts[] = $product_name;
            }
        }
        
        // 第三行：产品描述的英文翻译
        $translated_description = $this->translate_text($description, $service, $from_lang, $to_lang);
        if ($translated_description) {
            $description_parts[] = $translated_description;
        } else {
            // 如果翻译失败，使用原始描述
            $description_parts[] = $description;
        }
        
        // 组合描述内容，每行用换行符分隔
        return implode("\n", array_filter($description_parts));
    }
    
    private function translate_text($text, $service, $from_lang = 'zh', $to_lang = 'en') {
        // 根据API类型设置动态延迟
        $this->set_dynamic_delay($service);
        
        switch ($service) {
            case 'google':
                return $this->google_translate($text, $from_lang, $to_lang);
            case 'baidu':
                return $this->baidu_translate($text, $from_lang, $to_lang);
            case 'youdao':
                return $this->youdao_translate($text, $from_lang, $to_lang);
            default:
                return $this->google_translate($text, $from_lang, $to_lang);
        }
    }
    
    /**
     * 根据API服务类型设置动态延迟，避免频率限制
     */
    private function set_dynamic_delay($service) {
        $delay = 0;
        
        switch ($service) {
            case 'google':
                // Google翻译使用免费接口，需要严格的延迟
                $delay = rand(200000, 500000); // 200-500毫秒
                break;
            case 'baidu':
                // 百度翻译如果有API密钥，限制较宽松
                $app_id = get_option('woo_bulk_upload_baidu_app_id', '');
                $secret_key = get_option('woo_bulk_upload_baidu_secret_key', '');
                if (!empty($app_id) && !empty($secret_key)) {
                    $delay = rand(50000, 200000); // 50-200毫秒
                } else {
                    $delay = rand(200000, 500000); // 回退到Google级别的延迟
                }
                break;
            case 'youdao':
                // 有道翻译如果有API密钥，限制较宽松
                $app_key = get_option('woo_bulk_upload_youdao_app_key', '');
                $app_secret = get_option('woo_bulk_upload_youdao_app_secret', '');
                if (!empty($app_key) && !empty($app_secret)) {
                    $delay = rand(50000, 200000); // 50-200毫秒
                } else {
                    $delay = rand(200000, 500000); // 回退到Google级别的延迟
                }
                break;
        }
        
        if ($delay > 0) {
            usleep($delay);
        }
    }
    
    private function google_translate($text, $from_lang, $to_lang) {
        // 确保文本是 UTF-8 编码
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');
        
        // 预处理文本：处理特殊字符和格式
        $text = trim($text);
        
        // 如果文本为空，直接返回
        if (empty($text)) {
            return false;
        }
        
        // 延迟已通过set_dynamic_delay函数统一处理
        
        // 对于长文本，确保 URL 编码正确
        if (mb_strlen($text, 'UTF-8') > 100) {
            // 长文本可能需要特殊处理
            error_log('WooBulkUpload: 翻译长文本 (' . mb_strlen($text, 'UTF-8') . ' 字符): ' . mb_substr($text, 0, 50, 'UTF-8') . '...');
        }
        
        // 使用 Google 翻译的免费接口
        $url = 'https://translate.googleapis.com/translate_a/single';
        $params = array(
            'client' => 'gtx',
            'sl' => $from_lang,
            'tl' => $to_lang,
            'dt' => 't',
            'q' => $text
        );
        
        $url .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        
        $response = wp_remote_get($url, array(
            'timeout' => 30, // 增加超时时间
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                'Accept' => 'application/json, text/plain, */*',
                'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
                'Accept-Encoding' => 'gzip, deflate, br',
                'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
                'Referer' => 'https://translate.google.com/',
                'Origin' => 'https://translate.google.com'
            )
        ));
        
        if (is_wp_error($response)) {
            error_log('WooBulkUpload: 翻译请求失败: ' . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code === 429) {
            error_log('WooBulkUpload: Google翻译频率限制，文本: ' . mb_substr($text, 0, 50, 'UTF-8'));
            // 返回false，让前端重试机制处理
            return false;
        }
        
        if ($response_code !== 200) {
            error_log('WooBulkUpload: 翻译响应错误，状态码: ' . $response_code);
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // 确保响应体是 UTF-8 编码
        $body = mb_convert_encoding($body, 'UTF-8', 'auto');
        
        // 清理可能的 BOM 和特殊字符
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $body);
        
        $data = json_decode($body, true);
        
        // 记录原始响应用于调试
        if (mb_strlen($text, 'UTF-8') > 50) {
            error_log('WooBulkUpload: Google 翻译响应: ' . substr($body, 0, 200) . '...');
        }
        
        if (isset($data[0]) && is_array($data[0])) {
            $translated_parts = array();
            
            // Google 翻译可能返回多个分段，需要合并所有分段
            foreach ($data[0] as $segment) {
                if (isset($segment[0]) && !empty($segment[0])) {
                    $translated_parts[] = $segment[0];
                }
            }
            
            if (!empty($translated_parts)) {
                $translated = implode('', $translated_parts);
                
                // 记录翻译结果用于调试
                if (mb_strlen($text, 'UTF-8') > 50) {
                    error_log('WooBulkUpload: 翻译结果 (' . count($translated_parts) . ' 个分段): ' . mb_substr($translated, 0, 100, 'UTF-8') . '...');
                }
                
                // 确保翻译结果是 UTF-8 编码
                $translated = mb_convert_encoding($translated, 'UTF-8', 'auto');
                // 清理可能的HTML实体
                $translated = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $translated;
            }
        }
        
        // 如果解析失败，尝试分段翻译长文本
        if (mb_strlen($text, 'UTF-8') > 100) {
            error_log('WooBulkUpload: 尝试分段翻译长文本');
            return $this->translate_long_text($text, $from_lang, $to_lang);
        }
        
        // 记录错误
        error_log('WooBulkUpload: 翻译解析失败，原文: ' . mb_substr($text, 0, 50, 'UTF-8'));
        error_log('WooBulkUpload: 响应内容: ' . $body);
        
        return false;
    }
    
    private function baidu_translate($text, $from_lang, $to_lang) {
        // 百度翻译 API (需要配置 API Key)
        $app_id = get_option('woo_bulk_upload_baidu_app_id', '');
        $secret_key = get_option('woo_bulk_upload_baidu_secret_key', '');
        
        if (empty($app_id) || empty($secret_key)) {
            return $this->google_translate($text, $from_lang, $to_lang); // 回退到 Google 翻译
        }
        
        // 确保文本是 UTF-8 编码
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');
        
        $salt = rand(10000, 99999);
        $sign = md5($app_id . $text . $salt . $secret_key);
        
        $url = 'https://fanyi-api.baidu.com/api/trans/vip/translate';
        $params = array(
            'q' => $text,
            'from' => $from_lang,
            'to' => $to_lang,
            'appid' => $app_id,
            'salt' => $salt,
            'sign' => $sign
        );
        
        $response = wp_remote_post($url, array(
            'body' => $params,
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8'
            )
        ));
        
        if (is_wp_error($response)) {
            return $this->google_translate($text, $from_lang, $to_lang);
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // 确保响应体是 UTF-8 编码
        $body = mb_convert_encoding($body, 'UTF-8', 'auto');
        
        $data = json_decode($body, true);
        
        if (isset($data['trans_result'][0]['dst'])) {
            $translated = $data['trans_result'][0]['dst'];
            // 确保翻译结果是 UTF-8 编码并清理HTML实体
            $translated = mb_convert_encoding($translated, 'UTF-8', 'auto');
            $translated = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return $translated;
        }
        
        return $this->google_translate($text, $from_lang, $to_lang);
    }
    
    private function youdao_translate($text, $from_lang, $to_lang) {
        // 有道翻译 API (需要配置 API Key)
        $app_key = get_option('woo_bulk_upload_youdao_app_key', '');
        $app_secret = get_option('woo_bulk_upload_youdao_app_secret', '');
        
        if (empty($app_key) || empty($app_secret)) {
            return $this->google_translate($text, $from_lang, $to_lang); // 回退到 Google 翻译
        }
        
        // 确保文本是 UTF-8 编码
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');
        
        $salt = rand(10000, 99999);
        $curtime = time();
        $signStr = $app_key . $this->truncate($text) . $salt . $curtime . $app_secret;
        $sign = hash('sha256', $signStr);
        
        $url = 'https://openapi.youdao.com/api';
        $params = array(
            'q' => $text,
            'from' => $from_lang,
            'to' => $to_lang,
            'appKey' => $app_key,
            'salt' => $salt,
            'sign' => $sign,
            'signType' => 'v3',
            'curtime' => $curtime
        );
        
        $response = wp_remote_post($url, array(
            'body' => $params,
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8'
            )
        ));
        
        if (is_wp_error($response)) {
            return $this->google_translate($text, $from_lang, $to_lang);
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // 确保响应体是 UTF-8 编码
        $body = mb_convert_encoding($body, 'UTF-8', 'auto');
        
        $data = json_decode($body, true);
        
        if (isset($data['translation'][0])) {
            $translated = $data['translation'][0];
            // 确保翻译结果是 UTF-8 编码并清理HTML实体
            $translated = mb_convert_encoding($translated, 'UTF-8', 'auto');
            $translated = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return $translated;
        }
        
        return $this->google_translate($text, $from_lang, $to_lang);
    }
    
    private function truncate($q) {
        $len = mb_strlen($q, 'UTF-8');
        if ($len <= 20) {
            return $q;
        }
        return mb_substr($q, 0, 10, 'UTF-8') . $len . mb_substr($q, $len - 10, 10, 'UTF-8');
    }
    
    /**
     * 分段翻译长文本
     */
    private function translate_long_text($text, $from_lang, $to_lang) {
        // 按句号、换行符等分割文本
        $segments = preg_split('/([。\n\r]|(?<=\d)\.\s*(?=\d))/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $translated_segments = array();
        
        $current_segment = '';
        foreach ($segments as $segment) {
            $current_segment .= $segment;
            
            // 如果当前段落长度适中，进行翻译
            if (mb_strlen($current_segment, 'UTF-8') > 20 && mb_strlen($current_segment, 'UTF-8') < 200) {
                $translated = $this->translate_segment($current_segment, $from_lang, $to_lang);
                if ($translated) {
                    $translated_segments[] = $translated;
                } else {
                    $translated_segments[] = $current_segment; // 翻译失败时保留原文
                }
                $current_segment = '';
            }
        }
        
        // 处理剩余的文本
        if (!empty($current_segment)) {
            $translated = $this->translate_segment($current_segment, $from_lang, $to_lang);
            if ($translated) {
                $translated_segments[] = $translated;
            } else {
                $translated_segments[] = $current_segment;
            }
        }
        
        return implode('', $translated_segments);
    }
    
    /**
     * 翻译单个文本段落
     */
    private function translate_segment($text, $from_lang, $to_lang) {
        $text = trim($text);
        if (empty($text)) {
            return $text;
        }
        
        // 使用简化的 Google 翻译请求
        $url = 'https://translate.googleapis.com/translate_a/single';
        $params = array(
            'client' => 'gtx',
            'sl' => $from_lang,
            'tl' => $to_lang,
            'dt' => 't',
            'q' => $text
        );
        
        $url .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            )
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data[0][0][0])) {
            return $data[0][0][0];
        }
        
        return false;
    }
    
    /**
     * 设置产品属性
     */
    private function set_product_attributes($product_id, $data) {
        // 定义属性映射
         $attribute_mapping = array(
             'brand' => array(
                 'name' => 'brand',
                 'label' => 'Brand',
                 'value' => $data['brand'] ?? ''
             ),
             'country-of-origin' => array(
                 'name' => 'country-of-origin',
                 'label' => 'Country of Origin',
                 'value' => $data['country_of_origin'] ?? ''
             ),
             'shelf-life' => array(
                 'name' => 'shelf-life',
                 'label' => 'Shelf Life',
                 'value' => $data['shelf_life'] ?? ''
             ),
             'storage-method' => array(
                 'name' => 'storage-method',
                 'label' => 'Storage Method',
                 'value' => $data['storage_method'] ?? ''
             )
         );
        
        $product = wc_get_product($product_id);
        if (!$product) {
            error_log('WooBulkUpload: 无法获取产品对象 - ID: ' . $product_id);
            return;
        }
        
        $attributes_to_set = array();
        
        foreach ($attribute_mapping as $slug => $attr_info) {
            $value = trim($attr_info['value']);
            error_log('WooBulkUpload: 处理属性 - ' . $slug . ': "' . $value . '"');
            
            if (empty($value)) {
                error_log('WooBulkUpload: 属性值为空，跳过 - ' . $slug);
                continue;
            }
            
            // 获取或创建属性
            $attribute_id = $this->get_or_create_product_attribute($attr_info['name'], $attr_info['label']);
            
            if (!$attribute_id) {
                error_log('WooBulkUpload: 创建属性失败 - ' . $attr_info['label']);
                continue;
            }
            
            // 获取分类法名称
            $taxonomy_name = wc_attribute_taxonomy_name_by_id($attribute_id);
            
            // Fallback: 如果无法获取分类法名称，直接从数据库获取
            if (empty($taxonomy_name)) {
                global $wpdb;
                $attribute = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d",
                    $attribute_id
                ));
                
                if ($attribute) {
                    $taxonomy_name = wc_attribute_taxonomy_name($attribute->attribute_name);
                }
            }
            error_log('WooBulkUpload: 属性分类法名称 - ' . $taxonomy_name);
            
            // 确保分类法已注册
            if (!taxonomy_exists($taxonomy_name)) {
                $this->register_attribute_taxonomy($attribute_id, $attr_info['label']);
            }
            
            // 获取或创建属性项
            $term_id = $this->get_or_create_attribute_term($attribute_id, $value, $taxonomy_name);
            
            if (!$term_id) {
                error_log('WooBulkUpload: 创建属性项失败 - ' . $attr_info['label'] . ': ' . $value);
                continue;
            }
            
            // 设置产品的分类法关联
            $set_terms_result = wp_set_object_terms($product_id, array($term_id), $taxonomy_name, false);
            if (is_wp_error($set_terms_result)) {
                error_log('WooBulkUpload: 设置产品分类法关联失败 - ' . $set_terms_result->get_error_message());
                continue;
            }
            
            // 创建属性对象
            $attribute = new WC_Product_Attribute();
            $attribute->set_id($attribute_id);
            $attribute->set_name($taxonomy_name);
            $attribute->set_options(array($term_id));
            $attribute->set_position(count($attributes_to_set));
            $attribute->set_visible(true);  // 在产品页面可见
            $attribute->set_variation(false); // 不用于变体
            
            $attributes_to_set[$taxonomy_name] = $attribute;
            
            error_log('WooBulkUpload: 成功准备属性 - ' . $attr_info['label'] . ': ' . $value . ' (Term ID: ' . $term_id . ', Taxonomy: ' . $taxonomy_name . ')');
        }
        
        // 保存属性到产品
        if (!empty($attributes_to_set)) {
            // 获取现有属性（如果有的话）
            $existing_attributes = $product->get_attributes();
            
            // 合并新属性和现有属性
            $all_attributes = array_merge($existing_attributes, $attributes_to_set);
            
            // 设置所有属性
            $product->set_attributes($all_attributes);
            $save_result = $product->save();
            
            if (is_wp_error($save_result)) {
                error_log('WooBulkUpload: 保存产品属性失败 - ' . $save_result->get_error_message());
            } else {
                error_log('WooBulkUpload: 产品 ' . $product_id . ' 成功设置 ' . count($attributes_to_set) . ' 个新属性，总共 ' . count($all_attributes) . ' 个属性');
            }
        } else {
            error_log('WooBulkUpload: 产品 ' . $product_id . ' 没有属性需要设置');
        }
    }
    
    /**
     * 获取或创建产品属性
     */
    private function get_or_create_product_attribute($name, $label) {
        global $wpdb;
        
        $sanitized_name = sanitize_title($name);
        
        // 首先检查是否已存在相同名称的属性
        $existing_attribute = $wpdb->get_row($wpdb->prepare(
            "SELECT attribute_id, attribute_label FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
            $sanitized_name
        ));
        
        if ($existing_attribute) {
            error_log('WooBulkUpload: 找到现有属性 - ' . $label . ' (ID: ' . $existing_attribute->attribute_id . ')');
            
            // 如果现有属性的标签与新标签不同，更新标签
            if ($existing_attribute->attribute_label !== $label) {
                $wpdb->update(
                    $wpdb->prefix . 'woocommerce_attribute_taxonomies',
                    array('attribute_label' => $label),
                    array('attribute_id' => $existing_attribute->attribute_id)
                );
                
                // 清除缓存
                wp_cache_delete('woocommerce_attribute_taxonomies', 'woocommerce');
                delete_transient('wc_attribute_taxonomies');
                
                error_log('WooBulkUpload: 更新了现有属性的标签 - ' . $label . ' (ID: ' . $existing_attribute->attribute_id . ')');
            }
            
            return $existing_attribute->attribute_id;
        }
        
        // 创建新属性 - 设置为可见和可用于产品编辑
        $attribute_data = array(
            'attribute_label' => $label,
            'attribute_name' => $sanitized_name,
            'attribute_type' => 'select',
            'attribute_orderby' => 'menu_order',
            'attribute_public' => 1  // 设置为公开，这样在产品编辑页面可见
        );
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'woocommerce_attribute_taxonomies',
            $attribute_data
        );
        
        if ($result) {
            $attribute_id = $wpdb->insert_id;
            
            // 清除缓存
            wp_cache_delete('woocommerce_attribute_taxonomies', 'woocommerce');
            delete_transient('wc_attribute_taxonomies');
            
            error_log('WooBulkUpload: 成功创建属性 - ' . $label . ' (ID: ' . $attribute_id . ', Name: ' . $sanitized_name . ')');
            
            return $attribute_id;
        } else {
            error_log('WooBulkUpload: 创建属性失败 - ' . $label . ' (Name: ' . $sanitized_name . ')');
        }
        
        return false;
    }
    
    /**
     * 获取或创建属性项
     */
    private function get_or_create_attribute_term($attribute_id, $value, $taxonomy = null) {
        // 如果没有提供分类法名称，尝试获取
        if (empty($taxonomy)) {
            $taxonomy = wc_attribute_taxonomy_name_by_id($attribute_id);
            
            // Fallback: 如果无法获取分类法名称，直接从数据库获取
            if (empty($taxonomy)) {
                global $wpdb;
                $attribute = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d",
                    $attribute_id
                ));
                
                if ($attribute) {
                    $taxonomy = wc_attribute_taxonomy_name($attribute->attribute_name);
                    error_log('WooBulkUpload: Fallback获取分类法名称 - 属性ID: ' . $attribute_id . ', 名称: ' . $taxonomy);
                } else {
                    error_log('WooBulkUpload: Fallback获取属性信息失败 - 属性ID: ' . $attribute_id);
                }
            }
        } else {
            error_log('WooBulkUpload: 直接使用提供的分类法名称 - ' . $taxonomy);
        }
        
        error_log('WooBulkUpload: 尝试创建属性项 - 属性ID: ' . $attribute_id . ', 分类法: ' . $taxonomy . ', 值: "' . $value . '"');
        
        if (!$taxonomy) {
            error_log('WooBulkUpload: 无法获取分类法名称 - 属性ID: ' . $attribute_id);
            return false;
        }
        
        // 清理属性值
        $value = trim($value);
        if (empty($value)) {
            error_log('WooBulkUpload: 属性值为空');
            return false;
        }
        
        // 确保分类法已注册
        if (!taxonomy_exists($taxonomy)) {
            error_log('WooBulkUpload: 分类法不存在，尝试注册 - ' . $taxonomy);
            
            // 获取属性信息
            global $wpdb;
            $attribute = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d",
                $attribute_id
            ));
            
            if ($attribute) {
                $this->register_attribute_taxonomy($attribute_id, $attribute->attribute_label);
            } else {
                error_log('WooBulkUpload: 无法找到属性信息 - ID: ' . $attribute_id);
                return false;
            }
        }
        
        // 再次检查分类法是否存在
        if (!taxonomy_exists($taxonomy)) {
            error_log('WooBulkUpload: 分类法注册失败 - ' . $taxonomy);
            return false;
        }
        
        // 检查项是否已存在
        $existing_term = get_term_by('name', $value, $taxonomy);
        
        if ($existing_term && !is_wp_error($existing_term)) {
            error_log('WooBulkUpload: 找到现有属性项 - ' . $value . ' (ID: ' . $existing_term->term_id . ')');
            return $existing_term->term_id;
        }
        
        // 创建新项
        $result = wp_insert_term($value, $taxonomy, array(
            'slug' => sanitize_title($value)
        ));
        
        if (is_wp_error($result)) {
            error_log('WooBulkUpload: 创建属性项失败 - ' . $value . ': ' . $result->get_error_message());
            
            // 如果是重复项错误，尝试再次获取
            if ($result->get_error_code() === 'term_exists') {
                // 尝试通过slug获取
                $existing_term = get_term_by('slug', sanitize_title($value), $taxonomy);
                if ($existing_term && !is_wp_error($existing_term)) {
                    error_log('WooBulkUpload: 通过slug找到现有项 - ' . $value . ' (ID: ' . $existing_term->term_id . ')');
                    return $existing_term->term_id;
                }
                
                // 尝试通过名称再次获取
                $existing_term = get_term_by('name', $value, $taxonomy);
                if ($existing_term && !is_wp_error($existing_term)) {
                    error_log('WooBulkUpload: 重复错误后找到现有项 - ' . $value . ' (ID: ' . $existing_term->term_id . ')');
                    return $existing_term->term_id;
                }
            }
            
            return false;
        }
        
        if (isset($result['term_id'])) {
            error_log('WooBulkUpload: 成功创建属性项 - ' . $value . ' (ID: ' . $result['term_id'] . ', Taxonomy: ' . $taxonomy . ')');
            
            // 清除相关缓存
            clean_term_cache($result['term_id'], $taxonomy);
            
            return $result['term_id'];
        }
        
        error_log('WooBulkUpload: 创建属性项返回异常结果 - ' . print_r($result, true));
        return false;
    }
    
    /**
     * 注册单个属性分类法
     */
    private function register_attribute_taxonomy($attribute_id, $label) {
        // 调试：获取属性ID和标签
        error_log('WooBulkUpload: 开始注册 - 属性ID: ' . $attribute_id . ', 标签: ' . $label);
        
        // 获取分类法名称
        $attribute_name = wc_attribute_taxonomy_name_by_id($attribute_id);
        error_log('WooBulkUpload: wc_attribute_taxonomy_name_by_id 返回: ' . $attribute_name);
        
        // 直接使用wc_attribute_taxonomy_name生成分类法名称作为备份
        global $wpdb;
        $attribute = $wpdb->get_row($wpdb->prepare(
            "SELECT attribute_name FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d",
            $attribute_id
        ));
        
        $direct_taxonomy_name = '';
        if ($attribute) {
            $direct_taxonomy_name = wc_attribute_taxonomy_name($attribute->attribute_name);
            error_log('WooBulkUpload: 直接生成的分类法名称: ' . $direct_taxonomy_name);
        }
        
        // 使用直接生成的分类法名称（更可靠）
        $taxonomy_name = $direct_taxonomy_name ? $direct_taxonomy_name : $attribute_name;
        error_log('WooBulkUpload: 最终使用的分类法名称: ' . $taxonomy_name);
        
        // 验证分类法是否已存在
        $exists_before = taxonomy_exists($taxonomy_name);
        error_log('WooBulkUpload: 注册前分类法是否存在: ' . ($exists_before ? '是' : '否'));
        
        if ($exists_before) {
            error_log('WooBulkUpload: 分类法已存在 - ' . $taxonomy_name);
            return true;
        }
        
        // 定义分类法参数
        $args = array(
            'labels' => array(
                'name' => $label,
                'singular_name' => $label,
                'menu_name' => $label,
                'all_items' => '所有 ' . $label,
                'edit_item' => '编辑 ' . $label,
                'view_item' => '查看 ' . $label,
                'update_item' => '更新 ' . $label,
                'add_new_item' => '添加新 ' . $label,
                'new_item_name' => '新 ' . $label . ' 名称',
                'search_items' => '搜索 ' . $label,
                'popular_items' => '热门 ' . $label,
                'not_found' => '未找到 ' . $label,
            ),
            'hierarchical' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array(
                'slug' => $taxonomy_name,
                'with_front' => false,
            ),
            'show_in_nav_menus' => false,
            'public' => true,
            'publicly_queryable' => true,
            'show_in_menu' => false,
            'show_tagcloud' => false,
            'capabilities' => array(
                'manage_terms' => 'manage_product_terms',
                'edit_terms'   => 'edit_product_terms',
                'delete_terms' => 'delete_product_terms',
                'assign_terms' => 'assign_product_terms',
            ),
        );
        
        error_log('WooBulkUpload: 准备注册分类法 - 参数: ' . json_encode($args, JSON_UNESCAPED_UNICODE));
        
        // 注册分类法
        $result = register_taxonomy($taxonomy_name, array('product'), $args);
        
        error_log('WooBulkUpload: register_taxonomy 返回值类型: ' . gettype($result));
        
        if (is_wp_error($result)) {
            error_log('WooBulkUpload: 注册失败 - 错误: ' . $result->get_error_message());
            error_log('WooBulkUpload: 错误代码: ' . $result->get_error_code());
            return false;
        } else {
            error_log('WooBulkUpload: 注册分类法成功 - ' . $taxonomy_name);
            
            // 验证分类法是否真的注册成功
            $exists_after = taxonomy_exists($taxonomy_name);
            error_log('WooBulkUpload: 注册后分类法是否存在: ' . ($exists_after ? '是' : '否'));
            
            if ($exists_after) {
                error_log('WooBulkUpload: 验证成功 - 分类法 ' . $taxonomy_name . ' 已存在');
                return true;
            } else {
                error_log('WooBulkUpload: 验证失败 - 分类法 ' . $taxonomy_name . ' 不存在');
                
                // 尝试再次调用register_taxonomy，可能是时机问题
                error_log('WooBulkUpload: 尝试再次注册分类法');
                $result2 = register_taxonomy($taxonomy_name, array('product'), $args);
                if (!is_wp_error($result2)) {
                    $exists_after2 = taxonomy_exists($taxonomy_name);
                    error_log('WooBulkUpload: 第二次注册后分类法是否存在: ' . ($exists_after2 ? '是' : '否'));
                    return $exists_after2;
                }
                
                return false;
            }
        }
    }
    
    /**
     * 验证产品属性是否正确设置
     */
    private function verify_product_attributes($product_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            error_log('WooBulkUpload: 验证失败 - 无法获取产品: ' . $product_id);
            return;
        }
        
        $attributes = $product->get_attributes();
        error_log('WooBulkUpload: 产品 ' . $product_id . ' 验证结果 - 共有 ' . count($attributes) . ' 个属性');
        
        foreach ($attributes as $attr_name => $attribute) {
            if ($attribute instanceof WC_Product_Attribute) {
                $attr_id = $attribute->get_id();
                $attr_name_clean = $attribute->get_name();
                $attr_options = $attribute->get_options();
                $is_visible = $attribute->get_visible();
                
                error_log('WooBulkUpload: 属性详情 - 名称: ' . $attr_name_clean . ', ID: ' . $attr_id . ', 选项: ' . implode(',', $attr_options) . ', 可见: ' . ($is_visible ? '是' : '否'));
                
                // 获取属性值的实际文本
                if (!empty($attr_options)) {
                    foreach ($attr_options as $option_id) {
                        $term = get_term($option_id, $attr_name_clean);
                        if ($term && !is_wp_error($term)) {
                            error_log('WooBulkUpload: 属性值 - ' . $term->name . ' (Term ID: ' . $term->term_id . ')');
                        }
                    }
                }
            }
        }
        
        // 同时检查产品的meta数据
        $product_attributes_meta = get_post_meta($product_id, '_product_attributes', true);
        if ($product_attributes_meta) {
            error_log('WooBulkUpload: 产品 ' . $product_id . ' 的 _product_attributes meta: ' . print_r($product_attributes_meta, true));
        } else {
            error_log('WooBulkUpload: 产品 ' . $product_id . ' 没有 _product_attributes meta数据');
        }
    }
    
    /**
     * 处理分类预览请求
     */
    public function handle_category_preview() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        $products_data = json_decode(stripslashes($_POST['products']), true);
        
        if (empty($products_data)) {
            wp_send_json_error('没有产品数据');
        }
        
        // 分析所有分类
        $categories_to_create = array();
        $existing_categories = array();
        $all_category_paths = array();
        
        // 收集所有分类路径
        foreach ($products_data as $product_data) {
            if (!empty($product_data['categories'])) {
                $category_groups = $this->parse_categories($product_data['categories']);
                foreach ($category_groups as $category_parts) {
                    $full_path = implode(' > ', $category_parts);
                    if (!in_array($full_path, $all_category_paths)) {
                        $all_category_paths[] = $full_path;
                    }
                }
            }
        }
        
        // 检查每个分类路径
        foreach ($all_category_paths as $category_path) {
            $category_parts = explode(' > ', $category_path);
            $parent_id = 0;
            $current_path = '';
            
            foreach ($category_parts as $index => $category_name) {
                $category_name = trim($category_name);
                $current_path .= ($current_path ? ' > ' : '') . $category_name;
                $level = $index + 1;
                
                // 检查是否已处理过这个路径
                if (isset($categories_to_create[$current_path]) || isset($existing_categories[$current_path])) {
                    // 更新parent_id以便下一级使用
                    if (isset($existing_categories[$current_path])) {
                        $parent_id = $existing_categories[$current_path]['id'];
                    }
                    continue;
                }
                
                // 检查分类是否存在
                $existing_terms = get_terms(array(
                    'taxonomy' => 'product_cat',
                    'name' => $category_name,
                    'parent' => $parent_id,
                    'hide_empty' => false
                ));
                
                if (!empty($existing_terms) && !is_wp_error($existing_terms)) {
                    $term = $existing_terms[0];
                    $existing_categories[$current_path] = array(
                        'name' => $category_name,
                        'id' => $term->term_id,
                        'level' => $level,
                        'parent' => $parent_id,
                        'parent_name' => $index > 0 ? implode(' > ', array_slice($category_parts, 0, $index)) : '',
                        'full_path' => $current_path
                    );
                    $parent_id = $term->term_id;
                } else {
                    $categories_to_create[$current_path] = array(
                        'name' => $category_name,
                        'level' => $level,
                        'parent' => $parent_id,
                        'parent_name' => $index > 0 ? implode(' > ', array_slice($category_parts, 0, $index)) : '',
                        'full_path' => $current_path
                    );
                    // 注意：对于待创建的分类，我们不能设置parent_id，因为它还不存在
                }
            }
        }
        
        wp_send_json_success(array(
            'categories_to_create' => array_values($categories_to_create),
            'existing_categories' => array_values($existing_categories),
            'total_products' => count($products_data),
            'create_count' => count($categories_to_create),
            'existing_count' => count($existing_categories),
            'total_paths' => count($all_category_paths)
        ));
    }
    
    /**
     * 确保我们的属性是公开可见的
     */
    public function ensure_attributes_are_public() {
        global $wpdb;
        
        // 我们需要确保公开的属性名称
         $our_attributes = array(
             'brand' => 'Brand',
             'country-of-origin' => 'Country of Origin',
             'shelf-life' => 'Shelf Life',
             'storage-method' => 'Storage Method'
         );
        
        foreach ($our_attributes as $attr_name => $attr_label) {
            // 检查属性是否存在且是否为公开
            $attribute = $wpdb->get_row($wpdb->prepare(
                "SELECT attribute_id, attribute_public FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
                $attr_name
            ));
            
            if ($attribute && $attribute->attribute_public == 0) {
                // 更新为公开属性
                $wpdb->update(
                    $wpdb->prefix . 'woocommerce_attribute_taxonomies',
                    array('attribute_public' => 1),
                    array('attribute_id' => $attribute->attribute_id)
                );
                
                // 清除缓存
                wp_cache_delete('woocommerce_attribute_taxonomies', 'woocommerce');
                delete_transient('wc_attribute_taxonomies');
                
                error_log('WooBulkUpload: 更新属性为公开 - ' . $attr_label . ' (' . $attr_name . ')');
            }
        }
    }
    
    
    /**
     * 插件激活时执行
     */
    public function plugin_activation() {
        // 强制创建我们需要的属性
        $this->force_create_attributes();
        
        // 刷新重写规则
        flush_rewrite_rules();
    }
    
    /**
     * 强制创建属性
     */
    private function force_create_attributes() {
        $attributes_to_create = array(
            'brand' => 'Brand',
            'country-of-origin' => 'Country of Origin',
            'shelf-life' => 'Shelf Life',
            'storage-method' => 'Storage Method'
        );
        
        foreach ($attributes_to_create as $name => $label) {
            $attribute_id = $this->get_or_create_product_attribute($name, $label);
            if ($attribute_id) {
                // 立即注册分类法
                $this->register_attribute_taxonomy($attribute_id, $label);
                error_log('WooBulkUpload: 强制创建属性成功 - ' . $label . ' (ID: ' . $attribute_id . ')');
            }
        }
        
        // 清除所有相关缓存
        wp_cache_delete('woocommerce_attribute_taxonomies', 'woocommerce');
        delete_transient('wc_attribute_taxonomies');
        
        // 重新注册所有属性分类法
        $this->register_product_attribute_taxonomies();
    }
    
    /**
     * 测试属性创建
     */
    public function handle_test_attributes() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        // 测试数据
        $test_data = array(
            'brand' => 'Test Brand',
            'country_of_origin' => '中国',
            'shelf_life' => '12个月',
            'storage_method' => '阴凉干燥处保存'
        );
        
        // 创建一个测试产品
        $product = new WC_Product_Simple();
        $product->set_name('测试产品 - 属性测试');
        $product->set_status('draft'); // 设为草稿，避免显示在前端
        $product_id = $product->save();
        
        if ($product_id) {
            // 设置属性
            $this->set_product_attributes($product_id, $test_data);
            
            // 验证结果
            $this->verify_product_attributes($product_id);
            
            wp_send_json_success(array(
                'message' => '测试完成，请查看日志',
                'product_id' => $product_id
            ));
        } else {
            wp_send_json_error('创建测试产品失败');
        }
    }
    
    /**
     * 测试属性项创建
     */
    public function handle_test_attribute_terms() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        $results = array();
        
        // 测试数据
        $test_values = array(
            'brand' => 'Test Brand 测试品牌',
            'country-of-origin' => '中国',
            'shelf-life' => '12个月',
            'storage-method' => '阴凉干燥处保存'
        );
        
        foreach ($test_values as $attr_name => $value) {
            $result = array(
                'attribute' => $attr_name,
                'value' => $value,
                'success' => false,
                'message' => ''
            );
            
            // 获取属性ID
            global $wpdb;
            $attribute = $wpdb->get_row($wpdb->prepare(
                "SELECT attribute_id, attribute_label FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
                $attr_name
            ));
            
            if (!$attribute) {
                $result['message'] = '属性不存在';
                $results[] = $result;
                continue;
            }
            
            $result['attribute_id'] = $attribute->attribute_id;
            $result['attribute_label'] = $attribute->attribute_label;
            
            // 获取分类法名称
            $taxonomy = wc_attribute_taxonomy_name_by_id($attribute->attribute_id);
            $result['taxonomy'] = $taxonomy;
            
            // 检查分类法是否存在
            if (!taxonomy_exists($taxonomy)) {
                $result['message'] = '分类法不存在: ' . $taxonomy;
                $results[] = $result;
                continue;
            }
            
            // 尝试创建属性项
            $term_result = wp_insert_term($value, $taxonomy, array(
                'slug' => sanitize_title($value . '-' . time()) // 添加时间戳避免重复
            ));
            
            if (is_wp_error($term_result)) {
                $result['message'] = '创建失败: ' . $term_result->get_error_message();
            } else {
                $result['success'] = true;
                $result['term_id'] = $term_result['term_id'];
                $result['message'] = '创建成功';
            }
            
            $results[] = $result;
        }
        
        wp_send_json_success($results);
    }
    
    /**
     * 强制重新注册分类法
     */
    public function handle_force_register_taxonomies() {
        check_ajax_referer('woo_bulk_upload_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die('权限不足');
        }
        
        // 强制创建属性（如果不存在）
        $this->force_create_attributes();
        
        // 获取所有我们的属性并验证分类法
        $our_attributes = array(
            'brand' => 'Brand',
            'country-of-origin' => 'Country of Origin',
            'shelf-life' => 'Shelf Life',
            'storage-method' => 'Storage Method'
        );
        
        $results = array();
        
        foreach ($our_attributes as $attr_name => $attr_label) {
            global $wpdb;
            $attribute = $wpdb->get_row($wpdb->prepare(
                "SELECT attribute_id, attribute_name FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
                $attr_name
            ));
            
            if ($attribute) {
                // 先尝试使用wc_attribute_taxonomy_name_by_id获取分类法名称
                $taxonomy_name = wc_attribute_taxonomy_name_by_id($attribute->attribute_id);
                
                // 如果获取失败，使用attribute_name直接生成分类法名称（更可靠）
                if (empty($taxonomy_name)) {
                    $taxonomy_name = wc_attribute_taxonomy_name($attribute->attribute_name);
                }
                
                // 强制注册分类法
                $this->register_attribute_taxonomy($attribute->attribute_id, $attr_label);
                
                // 验证是否注册成功
                $exists = taxonomy_exists($taxonomy_name);
                
                $results[] = array(
                    'attribute' => $attr_label,
                    'taxonomy' => $taxonomy_name,
                    'exists' => $exists,
                    'message' => $exists ? '分类法注册成功' : '分类法注册失败'
                );
            } else {
                $results[] = array(
                    'attribute' => $attr_label,
                    'taxonomy' => 'N/A',
                    'exists' => false,
                    'message' => '属性不存在'
                );
            }
        }
        
        wp_send_json_success($results);
    }
}

new WooBulkUpload();