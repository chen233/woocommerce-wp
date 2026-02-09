<?php
/**
 * Plugin Name: WooCommerce Wishlist Export
 * Plugin URI: https://example.com
 * Description: Export wishlist products from WPC Smart Wishlist plugin to CSV format with product codes and names
 * Version: 1.0.0
 * Author: 飞鸟辽 合作微信 un_joli_chats
 * Text Domain: woo-wishlist-export
 * Requires Plugins: woocommerce, woo-smart-wishlist
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 定义插件常量
define('WWL_EXPORT_VERSION', '1.0.0');
define('WWL_EXPORT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WWL_EXPORT_PLUGIN_PATH', plugin_dir_path(__FILE__));

class WooWishlistExport {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_export_wishlist', array($this, 'export_wishlist'));
        add_action('wp_ajax_nopriv_export_wishlist', array($this, 'export_wishlist'));
    }
    
    public function init() {
        // 检查依赖插件是否激活
        if (!class_exists('WooCommerce') || !class_exists('WPCleverWoosw')) {
            add_action('admin_notices', array($this, 'dependency_notice'));
            return;
        }
        
        // 在心愿单页面添加导出按钮
        add_action('woosw_wishlist_items_before', array($this, 'add_export_button'), 10, 2);
    }
    
    public function dependency_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('Wishlist Export plugin requires WooCommerce and WPC Smart Wishlist plugins to work properly.', 'woo-wishlist-export'); ?></p>
        </div>
        <?php
    }
    
    public function enqueue_scripts() {
        // 只在心愿单页面加载脚本
        if (is_page() && class_exists('WPCleverWoosw')) {
            $page_id = WPCleverWoosw::get_page_id();
            if (is_page($page_id)) {
                wp_enqueue_script(
                    'woo-wishlist-export',
                    WWL_EXPORT_PLUGIN_URL . 'assets/wishlist-export.js',
                    array('jquery'),
                    WWL_EXPORT_VERSION,
                    true
                );
                
                wp_localize_script('woo-wishlist-export', 'wishlist_export_ajax', array(
                    'ajax_url' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('wishlist_export_nonce'),
                    'exporting_text' => __('Exporting CSV...', 'woo-wishlist-export'),
                    'exporting_excel_text' => __('Exporting Excel...', 'woo-wishlist-export'),
                    'export_text' => __('Export Wishlist', 'woo-wishlist-export')
                ));
                
                wp_enqueue_style(
                    'woo-wishlist-export',
                    WWL_EXPORT_PLUGIN_URL . 'assets/wishlist-export.css',
                    array(),
                    WWL_EXPORT_VERSION
                );
            }
        }
    }
    
    public function add_export_button($key, $products) {
        if (empty($products)) {
            return;
        }
        ?>
        <div class="woosw-export-wrapper">
            <div class="woosw-export-buttons">
                <button type="button" class="woosw-export-btn woosw-export-excel" data-key="<?php echo esc_attr($key); ?>" data-format="excel">
                    <?php _e('Export Excel', 'woo-wishlist-export'); ?>
                </button>
                <button type="button" class="woosw-export-btn woosw-export-csv" data-key="<?php echo esc_attr($key); ?>" data-format="csv">
                    <?php _e('Export CSV', 'woo-wishlist-export'); ?>
                </button>

            </div>
            <div class="woosw-export-info">
                <small><?php _e('Click button to download wishlist product information table', 'woo-wishlist-export'); ?></small>
            </div>
        </div>
        <?php
    }
    
    public function export_wishlist() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wishlist_export_nonce')) {
            wp_die('Security verification failed');
        }
        
        $key = sanitize_text_field($_POST['key']);
        $format = sanitize_text_field($_POST['format'] ?? 'csv');
        
        if (empty($key)) {
            wp_die('Invalid wishlist key');
        }
        
        // 获取心愿单商品
        if (class_exists('WPCleverWoosw')) {
            $products = WPCleverWoosw::get_ids($key);
        } else {
            wp_die('WPC Smart Wishlist plugin not activated');
        }
        
        if (empty($products)) {
            wp_die('Wishlist is empty');
        }
        
        // 准备导出数据
        $export_data = $this->prepare_export_data($products);
        
        // 根据格式导出
        if ($format === 'excel') {
            $this->export_excel($export_data);
        } else {
            $this->export_csv($export_data);
        }
    }
    
    private function prepare_export_data($products) {
        $export_data = array();
        $export_data[] = array('Product Code', 'Brand Name', 'Product Name', 'Inquiry Quantity (Ctns)','Price', 'Note' ); // 表头
        
        foreach ($products as $product_id => $product_data) {
            $product = wc_get_product($product_id);
            
            if (!$product || $product->get_status() !== 'publish') {
                continue;
            }
            
            // 获取商品编码（SKU）
            $sku = $product->get_sku();
            if (empty($sku)) {
                $sku = 'ID-' . $product_id; // 如果没有SKU，使用产品ID
            }
            
            // 获取品牌名称
            $brand_name = '';
            // 尝试从产品属性中获取品牌
            $brand_attribute = $product->get_attribute('brand');
            if (!empty($brand_attribute)) {
                $brand_name = $brand_attribute;
            } else {
                // 尝试从品牌分类法获取
                $brand_terms = wp_get_post_terms($product_id, 'product_brand', array('fields' => 'names'));
                if (!empty($brand_terms) && !is_wp_error($brand_terms)) {
                    $brand_name = implode(', ', $brand_terms);
                } else {
                    // 尝试从自定义字段获取
                    $brand_meta = get_post_meta($product_id, '_brand', true);
                    if (!empty($brand_meta)) {
                        $brand_name = $brand_meta;
                    } else {
                        // 尝试从其他常见的品牌字段获取
                        $brand_meta = get_post_meta($product_id, 'brand', true);
                        if (!empty($brand_meta)) {
                            $brand_name = $brand_meta;
                        }
                    }
                }
            }
            
            // 获取商品名称
            $name = $product->get_name();
            
            $export_data[] = array(
                $sku,
                $brand_name,
                $name,
                '', // Price - 空列
                '', // Note - 空列
                ''  // Inquiry Quantity (Ctns) - 空列
            );
        }
        
        return $export_data;
    }
    
    private function export_csv($export_data) {
        // 生成CSV文件
        $filename = 'wishlist_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // 输出BOM以支持中文
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        foreach ($export_data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
    
    private function export_excel($export_data) {
        // 检查是否有PhpSpreadsheet库
        if (!$this->check_phpspreadsheet()) {
            // 如果没有PhpSpreadsheet，使用简单的HTML表格作为Excel
            $this->export_html_excel($export_data);
            return;
        }
        
        require_once WWL_EXPORT_PLUGIN_PATH . 'vendor/autoload.php';
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // 设置表头样式
        $headerStyle = [
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => 'Arial'
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2E75B6']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '1F4E79']
                ]
            ]
        ];
        
        // 数据样式
        $dataStyle = [
            'font' => [
                'size' => 11,
                'name' => 'Arial'
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'D0D0D0']
                ]
            ]
        ];
        
        // 交替行样式
        $alternateRowStyle = [
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F8F9FA']
            ]
        ];
        
        // 填充数据
        $row = 1;
        foreach ($export_data as $rowData) {
            $col = 'A';
            foreach ($rowData as $cellData) {
                $sheet->setCellValue($col . $row, $cellData);
                $col++;
            }
            $row++;
        }
        
        // 应用表头样式
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        
        // 应用数据样式和交替行颜色
        if ($row > 2) {
            $sheet->getStyle('A2:F' . ($row - 1))->applyFromArray($dataStyle);
            
            // 应用交替行颜色
            for ($i = 3; $i < $row; $i += 2) {
                $sheet->getStyle('A' . $i . ':F' . $i)->applyFromArray($alternateRowStyle);
            }
        }
        
        // 自动调整列宽，并设置最小和最大宽度
        $columnWidths = [
            'A' => ['min' => 15, 'max' => 25], // Product Code
            'B' => ['min' => 12, 'max' => 20], // Brand Name
            'C' => ['min' => 25, 'max' => 40], // Product Name
            'D' => ['min' => 10, 'max' => 15], // Price
            'E' => ['min' => 15, 'max' => 25], // Note
            'F' => ['min' => 30, 'max' => 50]  // Inquiry Quantity (Ctns) - 进一步增加宽度
        ];
        
        foreach ($columnWidths as $col => $widthConfig) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            
            // 计算实际内容宽度
            $calculatedWidth = $sheet->getColumnDimension($col)->getWidth();
            if ($calculatedWidth == -1) { // AutoSize还未计算
                $calculatedWidth = 25; // 默认宽度
            }
            
            // 应用最小和最大宽度限制
            $finalWidth = max($widthConfig['min'], min($widthConfig['max'], $calculatedWidth));
            $sheet->getColumnDimension($col)->setWidth($finalWidth);
        }
        
        // 设置行高
        $sheet->getRowDimension(1)->setRowHeight(30); // 表头行高
        for ($i = 2; $i < $row; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(25); // 数据行高
        }
        
        // 冻结表头行
        $sheet->freezePane('A2');
        
        // 生成文件
        $filename = 'wishlist_export_' . date('Y-m-d_H-i-s') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    private function export_html_excel($export_data) {
        // 使用HTML表格格式作为Excel的备选方案，但保存为xlsx格式
        $filename = 'wishlist_export_' . date('Y-m-d_H-i-s') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // 创建一个简单的XML结构来生成真正的xlsx文件
        $this->create_simple_xlsx($export_data, $filename);
    }
    
    private function create_simple_xlsx($export_data, $filename) {
        // 创建临时目录
        $temp_dir = sys_get_temp_dir() . '/xlsx_' . uniqid();
        mkdir($temp_dir);
        mkdir($temp_dir . '/_rels');
        mkdir($temp_dir . '/docProps');
        mkdir($temp_dir . '/xl');
        mkdir($temp_dir . '/xl/_rels');
        mkdir($temp_dir . '/xl/worksheets');
        
        // 创建[Content_Types].xml
        file_put_contents($temp_dir . '/[Content_Types].xml', 
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>' .
            '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>' .
            '</Types>'
        );
        
        // 创建_rels/.rels
        file_put_contents($temp_dir . '/_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>' .
            '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>' .
            '</Relationships>'
        );
        
        // 创建docProps/core.xml
        file_put_contents($temp_dir . '/docProps/core.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' .
            '<dc:creator>WooCommerce Wishlist Export</dc:creator>' .
            '<dcterms:created xsi:type="dcterms:W3CDTF">' . date('c') . '</dcterms:created>' .
            '<dc:title>Wishlist Export</dc:title>' .
            '</cp:coreProperties>'
        );
        
        // 创建docProps/app.xml
        file_put_contents($temp_dir . '/docProps/app.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">' .
            '<Application>WooCommerce Wishlist Export</Application>' .
            '<DocSecurity>0</DocSecurity>' .
            '<ScaleCrop>false</ScaleCrop>' .
            '<SharedDoc>false</SharedDoc>' .
            '<HyperlinksChanged>false</HyperlinksChanged>' .
            '<AppVersion>1.0.0</AppVersion>' .
            '</Properties>'
        );
        
        // 创建xl/workbook.xml
        file_put_contents($temp_dir . '/xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets>' .
            '<sheet name="Wishlist" sheetId="1" r:id="rId1"/>' .
            '</sheets>' .
            '</workbook>'
        );
        
        // 创建xl/_rels/workbook.xml.rels
        file_put_contents($temp_dir . '/xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>'
        );
        
        // 创建工作表数据
        $sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<cols>' .
            '<col min="1" max="1" width="20" customWidth="1"/>' . // Product Code
            '<col min="2" max="2" width="16" customWidth="1"/>' . // Brand Name
            '<col min="3" max="3" width="35" customWidth="1"/>' . // Product Name
            '<col min="4" max="4" width="30" customWidth="1"/>' . // Inquiry Quantity (Ctns) - 增加宽度            
            '<col min="5" max="5" width="20" customWidth="1"/>' . // Price
            '<col min="6" max="6" width="35" customWidth="1"/>' . // Note
            '</cols>' .
            '<sheetData>';
        
        $row_num = 1;
        foreach ($export_data as $row_data) {
            $sheet_xml .= '<row r="' . $row_num . '">';
            $col_num = 1;
            foreach ($row_data as $cell_data) {
                $col_letter = chr(64 + $col_num); // A, B, C, etc.
                $cell_ref = $col_letter . $row_num;
                
                if ($row_num == 1) {
                    // 表头样式
                    $sheet_xml .= '<c r="' . $cell_ref . '" t="inlineStr" s="1">';
                } else {
                    // 数据样式
                    $sheet_xml .= '<c r="' . $cell_ref . '" t="inlineStr">';
                }
                
                $sheet_xml .= '<is><t>' . htmlspecialchars($cell_data, ENT_XML1) . '</t></is>';
                $sheet_xml .= '</c>';
                $col_num++;
            }
            $sheet_xml .= '</row>';
            $row_num++;
        }
        
        $sheet_xml .= '</sheetData></worksheet>';
        
        file_put_contents($temp_dir . '/xl/worksheets/sheet1.xml', $sheet_xml);
        
        // 创建样式文件
        $styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<fonts count="2">' .
            '<font><sz val="11"/><name val="Arial"/></font>' .
            '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>' .
            '</fonts>' .
            '<fills count="3">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FF2E75B6"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' .
            '<border><left style="medium"><color rgb="FF1F4E79"/></left><right style="medium"><color rgb="FF1F4E79"/></right><top style="medium"><color rgb="FF1F4E79"/></top><bottom style="medium"><color rgb="FF1F4E79"/></bottom><diagonal/></border>' .
            '</borders>' .
            '<cellXfs count="2">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>' .
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' .
            '</cellXfs>' .
            '</styleSheet>';
        
        file_put_contents($temp_dir . '/xl/styles.xml', $styles_xml);
        
        // 创建ZIP文件
        $zip = new ZipArchive();
        $zip_path = $temp_dir . '.xlsx';
        
        if ($zip->open($zip_path, ZipArchive::CREATE) === TRUE) {
            $this->add_dir_to_zip($zip, $temp_dir, '');
            $zip->close();
            
            // 输出文件
            readfile($zip_path);
            
            // 清理临时文件
            unlink($zip_path);
        }
        
        // 清理临时目录
        $this->remove_directory($temp_dir);
        exit;
    }
    
    private function add_dir_to_zip($zip, $dir, $zip_dir) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $file_path = $dir . '/' . $file;
                $zip_path = $zip_dir . $file;
                
                if (is_dir($file_path)) {
                    $zip->addEmptyDir($zip_path);
                    $this->add_dir_to_zip($zip, $file_path, $zip_path . '/');
                } else {
                    $zip->addFile($file_path, $zip_path);
                }
            }
        }
    }
    
    private function remove_directory($dir) {
        if (is_dir($dir)) {
            $files = scandir($dir);
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    $file_path = $dir . '/' . $file;
                    if (is_dir($file_path)) {
                        $this->remove_directory($file_path);
                    } else {
                        unlink($file_path);
                    }
                }
            }
            rmdir($dir);
        }
    }
    
    private function check_phpspreadsheet() {
        return file_exists(WWL_EXPORT_PLUGIN_PATH . 'vendor/autoload.php') && 
               class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet');
    }
}

// 初始化插件
new WooWishlistExport();